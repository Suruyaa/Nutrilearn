<?php

namespace App\Services;

use App\Models\IndonesianRecipe;
use App\Models\VerifiedDishMemory;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class VisualRagService
{
    /**
     * Compress uploaded IRL photo (max 800px width, JPEG ~50KB) for Plan A 5 GB storage hygiene.
     */
    public function storeCompressedImage(UploadedFile $file, string $folder = 'scans/temp'): string
    {
        $maxWidth = config('nutrilearn.limits.max_image_width', 800);
        $quality = config('nutrilearn.limits.jpeg_quality', 75);

        $raw = file_get_contents($file->getRealPath());
        $img = @imagecreatefromstring($raw);

        $filename = $folder . '/' . uniqid('dish_', true) . '.jpg';

        if ($img === false) {
            throw new \InvalidArgumentException('File bukan gambar yang valid.');
        }

        $w = imagesx($img);
        $h = imagesy($img);
        if ($w > $maxWidth) {
            $newW = $maxWidth;
            $newH = (int) round(($h / $w) * $newW);
            $resized = imagecreatetruecolor($newW, $newH);
            imagecopyresampled($resized, $img, 0, 0, 0, 0, $newW, $newH, $w, $h);
            imagedestroy($img);
            $img = $resized;
        }
        ob_start();
        imagejpeg($img, null, $quality);
        $compressed = ob_get_clean();
        imagedestroy($img);

        Storage::disk('public')->put($filename, $compressed);
        return $filename;
    }

    /**
     * Pure-PHP cosine similarity search over verified_dish_memory (fast for thousands of vectors on 1 GB RAM).
     *
     * @param float[] $queryVector
     */
    public function findSimilarDishesByVector(array $queryVector, int $topK = 3, float $minScore = 0.65): array
    {
        if (empty($queryVector)) {
            return [];
        }

        $memories = VerifiedDishMemory::where('status', 'auto_verified')
            ->whereNotNull('embedding_json')
            ->get(['id', 'dish_name', 'image_path', 'visual_description', 'embedding_json', 'components_json', 'verified_count']);

        $scored = [];
        foreach ($memories as $mem) {
            $vec = json_decode($mem->embedding_json, true);
            if (!is_array($vec) || count($vec) !== count($queryVector)) {
                continue;
            }
            $score = $this->cosineSimilarity($queryVector, $vec);
            if ($score >= $minScore) {
                $scored[] = [
                    'score' => round($score, 4),
                    'memory' => $mem,
                ];
            }
        }

        usort($scored, fn ($a, $b) => $b['score'] <=> $a['score']);
        return array_slice($scored, 0, $topK);
    }

    public function findSimilarDishesByName(string $dishName, int $limit = 3): array
    {
        $dishName = trim($dishName);
        if ($dishName === '') {
            return [];
        }

        $matches = VerifiedDishMemory::where('status', 'auto_verified')
            ->whereRaw('MATCH(dish_name) AGAINST(? IN NATURAL LANGUAGE MODE)', [$dishName])
            ->limit($limit)
            ->get();

        if ($matches->isEmpty()) {
            $matches = VerifiedDishMemory::where('status', 'auto_verified')
                ->where('dish_name', 'LIKE', "%{$dishName}%")
                ->limit($limit)
                ->get();
        }

        return $matches->toArray();
    }

    public function searchIndonesianRecipes(string $dishName, int $limit = 3): array
    {
        $dishName = trim($dishName);
        if ($dishName === '') {
            return [];
        }

        $recipes = IndonesianRecipe::whereRaw('MATCH(title) AGAINST(? IN NATURAL LANGUAGE MODE)', [$dishName])
            ->limit($limit)
            ->get();

        if ($recipes->isEmpty()) {
            $recipes = IndonesianRecipe::where('title', 'LIKE', "%{$dishName}%")
                ->limit($limit)
                ->get();
        }

        return $recipes->map(fn ($r) => [
            'title' => $r->title,
            'ingredients' => json_decode($r->ingredients, true) ?: [$r->ingredients],
        ])->toArray();
    }

    /**
     * @param float[] $a
     * @param float[] $b
     */
    public function cosineSimilarity(array $a, array $b): float
    {
        $dot = 0.0;
        $normA = 0.0;
        $normB = 0.0;
        $n = count($a);
        for ($i = 0; $i < $n; $i++) {
            $dot += $a[$i] * $b[$i];
            $normA += $a[$i] * $a[$i];
            $normB += $b[$i] * $b[$i];
        }
        $denom = sqrt($normA) * sqrt($normB);
        return $denom > 0.0 ? ($dot / $denom) : 0.0;
    }
}
