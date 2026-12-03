<?php

namespace App\Console\Commands;

use App\Models\FoodTkpi;
use App\Models\LearningQueue;
use App\Models\VerifiedDishMemory;
use App\Services\GeminiApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ProcessLearningQueue extends Command
{
    protected $signature = 'nutrilearn:learn';
    protected $description = 'Automated Background Learning + Full-Auto Quality Gate + Temp Photo Cleanup (Plan A)';

    public function handle(GeminiApiService $gemini): int
    {
        $this->processQueue($gemini);
        $this->cleanupTempPhotos();
        return self::SUCCESS;
    }

    private function processQueue(GeminiApiService $gemini): void
    {
        $pending = LearningQueue::where('status', 'pending')->limit(50)->get();
        if ($pending->isEmpty()) {
            $this->line('No pending items in learning_queue.');
            return;
        }

        $minG = (float) config('nutrilearn.quality_gate.min_gram_per_item', 1.0);
        $maxG = (float) config('nutrilearn.quality_gate.max_gram_per_item', 2000.0);
        $maxTotal = (float) config('nutrilearn.quality_gate.max_total_dish_gram', 3000.0);

        foreach ($pending as $item) {
            $payload = $item->payload_json ?? [];
            $components = $payload['components'] ?? [];

            // Quality Gate: every component must have valid TKPI kode_pangan & reasonable gramasi
            $validComponents = [];
            $totalGram = 0.0;
            $errors = [];

            foreach ($components as $comp) {
                $kode = $comp['kode_pangan'] ?? '';
                $gram = (float) ($comp['berat_g'] ?? 0);

                if ($gram < $minG || $gram > $maxG) {
                    $errors[] = "Gramasi tidak wajar ({$gram}g) untuk {$kode}";
                    continue;
                }

                $food = FoodTkpi::where('kode_pangan', $kode)->first();
                if (!$food) {
                    $errors[] = "Kode TKPI tidak ditemukan: {$kode}";
                    continue;
                }

                $validComponents[] = [
                    'kode_pangan' => $food->kode_pangan,
                    'nama_pangan' => $food->nama_pangan,
                    'berat_g' => $gram,
                    'urt' => $comp['urt'] ?? null,
                ];
                $totalGram += $gram;
            }

            if (empty($validComponents) || $totalGram > $maxTotal) {
                $item->update([
                    'status' => 'failed',
                    'audit_note' => 'Ditolak Quality Gate: ' . implode('; ', $errors ?: ["Total gramasi ({$totalGram}g) melebihi batas {$maxTotal}g"]),
                    'processed_at' => now(),
                ]);
                continue;
            }

            // Move temp photo to verified folder if present
            $verifiedImagePath = $item->image_path;
            if ($verifiedImagePath && str_starts_with($verifiedImagePath, 'scans/temp/') && Storage::disk('public')->exists($verifiedImagePath)) {
                $newPath = str_replace('scans/temp/', 'scans/verified/', $verifiedImagePath);
                Storage::disk('public')->move($verifiedImagePath, $newPath);
                $verifiedImagePath = $newPath;
            }

            $visualDesc = $payload['visual_description'] ?? $item->dish_name;
            $embedding = $gemini->embedText($item->dish_name . ' - ' . $visualDesc);

            // Upsert / consensus update in verified_dish_memory (Full Otomatis)
            $existing = VerifiedDishMemory::whereRaw('LOWER(dish_name) = ?', [strtolower($item->dish_name)])->first();
            if ($existing) {
                $existing->update([
                    'components_json' => $validComponents,
                    'image_path' => $verifiedImagePath ?: $existing->image_path,
                    'visual_description' => $visualDesc,
                    'embedding_json' => !empty($embedding) ? json_encode($embedding) : $existing->embedding_json,
                    'verified_count' => $existing->verified_count + 1,
                    'status' => 'auto_verified',
                    'audit_note' => 'Auto-updated via Quality Gate consensus at ' . now()->toDateTimeString(),
                ]);
            } else {
                VerifiedDishMemory::create([
                    'dish_name' => $item->dish_name,
                    'image_path' => $verifiedImagePath,
                    'visual_description' => $visualDesc,
                    'embedding_json' => !empty($embedding) ? json_encode($embedding) : null,
                    'components_json' => $validComponents,
                    'status' => 'auto_verified',
                    'verified_count' => 1,
                    'source' => $item->type === 'correction' ? 'user_correction' : 'auto_enrichment',
                    'audit_note' => 'Auto-verified by Quality Gate at ' . now()->toDateTimeString(),
                ]);
            }

            $item->update([
                'status' => 'processed',
                'audit_note' => 'Lolos Quality Gate (Full Otomatis). Komponen valid: ' . count($validComponents),
                'processed_at' => now(),
            ]);
        }

        $this->info('Processed ' . $pending->count() . ' items from learning_queue.');
    }

    private function cleanupTempPhotos(): void
    {
        $ttlDays = (int) config('nutrilearn.limits.temp_photo_ttl_days', 7);
        $cutoff = now()->subDays($ttlDays)->timestamp;

        $deleted = 0;
        foreach (Storage::disk('public')->files('scans/temp') as $file) {
            if (Storage::disk('public')->lastModified($file) < $cutoff) {
                Storage::disk('public')->delete($file);
                $deleted++;
            }
        }
        if ($deleted > 0) {
            $this->line("Cleaned up {$deleted} expired temporary scan photos.");
        }
    }
}
