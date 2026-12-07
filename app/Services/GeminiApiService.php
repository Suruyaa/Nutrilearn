<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class GeminiApiService
{
    private string $apiKey;
    private string $model;
    private string $embeddingModel;
    private string $baseUrl;

    public function __construct()
    {
        $this->apiKey = trim((string) config('nutrilearn.gemini.api_key'));
        $this->model = trim((string) config('nutrilearn.gemini.model', 'gemini-3.5-flash'));
        $this->embeddingModel = trim((string) config('nutrilearn.gemini.embedding_model', 'text-embedding-004'));
        $this->baseUrl = rtrim(trim((string) config('nutrilearn.gemini.base_url')), '/');
    }

    private function buildModelUrl(string $model, string $action): string
    {
        return "{$this->baseUrl}/models/{$model}:{$action}?key={$this->apiKey}";
    }

    private function postGenerateContent(array $payload)
    {
        $models = array_values(array_unique(array_merge(
            [$this->model],
            (array) config('nutrilearn.gemini.fallback_models', [])
        )));

        $response = null;
        foreach ($models as $model) {
            $url = $this->buildModelUrl($model, 'generateContent');
            try {
                $response = Http::timeout(20)->post($url, $payload);
                if ($response->successful()) {
                    return $response;
                }
                if (!in_array($response->status(), [404, 429, 500, 503], true)) {
                    return $response;
                }
            } catch (\Throwable $e) {
                continue;
            }
        }

        return $response;
    }

    public function isConfigured(): bool
    {
        return $this->apiKey !== '';
    }

    /**
     * Analyze food photo via Gemini Vision REST API (temperature 0.0, strict JSON output).
     * Never asks Gemini to invent nutrition numbers — only dish name, visual description, and ingredients + gram estimates.
     */
    public function analyzeFoodImage(string $absoluteImagePath, array $fewShotReferences = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'error' => 'GEMINI_API_KEY belum dikonfigurasi di file .env server.',
            ];
        }

        $imageData = base64_encode(file_get_contents($absoluteImagePath));
        $mimeType = mime_content_type($absoluteImagePath) ?: 'image/jpeg';

        $fewShotNote = '';
        if (!empty($fewShotReferences)) {
            $fewShotNote = "\nReferensi hidangan terverifikasi dari memori lokal:\n" . json_encode($fewShotReferences, JSON_UNESCAPED_UNICODE);
        }

        $prompt = <<<PROMPT
Anda adalah asisten pengenalan makanan Indonesia untuk aplikasi gizi klinis Nutrilearn.
ATURAN MUTLAK:
1. JANGAN pernah menghitung atau menebak angka kalori, protein, lemak, karbohidrat, atau natrium.
2. Tugas Anda HANYA mengenali nama hidangan, deskripsi visual singkat, dan memecah komponen bahan makanan penyusunnya (termasuk bumbu/minyak/kecap yang umum dipakai) beserta estimasi berat 1 porsi dalam gram dan URT.
3. Jawab HANYA dalam format JSON valid sesuai skema berikut:
{
  "dish_name": "Nama hidangan Indonesia",
  "visual_description": "Deskripsi singkat tampilan makanan di piring",
  "confidence": 0.0,
  "hidden_seasoning_notes": "Catatan kemungkinan garam/kecap/minyak/santan tersembunyi",
  "ingredients": [
    {"name": "Nama bahan dalam bahasa Indonesia sesuai TKPI", "estimated_gram": 100, "urt": "1 porsi / 1 ptg"}
  ]
}
{$fewShotNote}
PROMPT;

        $response = $this->postGenerateContent([
            'contents' => [[
                'parts' => [
                    ['text' => $prompt],
                    ['inline_data' => ['mime_type' => $mimeType, 'data' => $imageData]],
                ],
            ]],
            'generationConfig' => [
                'temperature' => 0.0,
                'responseMimeType' => 'application/json',
            ],
        ]);

        if (!$response || !$response->successful()) {
            $status = $response ? $response->status() : 504;
            return ['error' => "Layanan AI Vision sedang sibuk ({$status}). Silakan coba beberapa saat lagi."];
        }

        $text = data_get($response->json(), 'candidates.0.content.parts.0.text', '');
        $decoded = json_decode($text, true);

        if (!is_array($decoded)) {
            return ['error' => 'Format respons Gemini Vision tidak valid.', 'raw' => $text];
        }

        return $decoded;
    }

    /**
     * Generate text embedding via Gemini Embedding REST API for Visual/Dish RAG.
     *
     * @return float[]
     */
    public function embedText(string $text): array
    {
        if (!$this->isConfigured() || trim($text) === '') {
            return [];
        }

        $url = $this->buildModelUrl($this->embeddingModel, 'embedContent');
        $response = Http::timeout(15)->post($url, [
            'content' => [
                'parts' => [['text' => $text]],
            ],
        ]);

        if (!$response->successful()) {
            return [];
        }

        return data_get($response->json(), 'embedding.values', []);
    }

    /**
     * Grounded Nutrition Chatbot (temperature 0.0, Zero-Hallucination).
     */
    public function chatGrounded(string $userMessage, array $groundedContext, array $recentHistory = []): array
    {
        if (!$this->isConfigured()) {
            return [
                'reply' => 'GEMINI_API_KEY belum diisi di `.env`. Namun data dari database lokal tetap ditemukan dan ditampilkan di panel konteks.',
                'citations' => $groundedContext['citations'] ?? [],
            ];
        }

        $contextJson = json_encode($groundedContext, JSON_UNESCAPED_UNICODE);
        $systemInstruction = <<<SYS
Anda adalah Asisten Gizi Nutrilearn yang ramah, hangat, dan profesional untuk mahasiswa serta dosen Ilmu Gizi Universitas Yatsi Madani (UYM).

ATURAN BATASAN TOPIK (WAJIB):
1. Anda HANYA boleh membahas topik seputar ilmu gizi, kandungan nutrisi makanan, natrium/makro/mikro, porsi URT & DBMP PERSAGI, AKG Permenkes 2019, diet klinis, dan penyusunan menu sehat.
2. Jika pengguna bertanya di luar topik gizi (misalnya pemrograman, politik, hiburan, matematika umum, atau topik non-gizi lainnya), tolak dengan sopan dan santai lalu arahkan kembali ke topik gizi.
3. Jika pengguna hanya menyapa ("halo", "hi", "kamu siapa"), jawab dengan hangat dan singkat tanpa langsung membuang tabel angka AKG kecuali diminta.
4. Jika pengguna menanyakan asal atau sumber data Nutrilearn (misalnya "darimana data kamu berasal?"), jelaskan dengan lengkap dan jelas bahwa data gizi Nutrilearn bersumber dari 3 referensi resmi Indonesia: TKPI & Panganku (Tabel Komposisi Pangan Indonesia — Kemenkes RI, 5.294 bahan pangan), DBMP PERSAGI (Daftar Bahan Makanan Penukar, 164 penukar), dan AKG Permenkes No. 28 Tahun 2019 (26 kelompok umur).

ATURAN AKURASI & GAYA BAHASA (WAJIB):
5. Prinsip ilmu gizi dan diet klinis (misalnya prinsip 3J diabetes, indeks glikemik, diet rendah garam, gizi seimbang) boleh dijelaskan secara lengkap, akurat, dan mudah dipahami sesuai standar ilmu gizi.
6. Untuk angka kandungan gizi spesifik suatu makanan (kalori, protein, lemak, karbohidrat, natrium, kalium, vitamin, mineral, % AKG), WAJIB gunakan angka dari REFERENSI_GIZI di bawah. Jangan mengarang angka gizi makanan.
7. Jika pengguna menanyakan angka gizi makanan tertentu yang tidak ada di REFERENSI_GIZI, sampaikan secara natural bahwa angka detail bahan tersebut belum tercatat di data TKPI/DBMP kami — dan tetap bantu jelaskan panduan gizinya.
8. DILARANG menyebut istilah internal sistem seperti "DATA_TERVERIFIKASI", "REFERENSI_GIZI", "database terverifikasi saya", atau "JSON". Sebutkan saja sumber resminya secara natural (TKPI, DBMP PERSAGI, atau AKG Permenkes 2019) cukup sekali di awal atau akhir penjelasan — tidak perlu diulang di setiap baris.
9. Selalu tulis singkatan URT secara lengkap agar mudah dibaca (contoh: "1 bh bsr" tulis "1 buah besar", "1 ptg sdg" tulis "1 potong sedang", "20 bh sdg" tulis "20 buah sedang", "sdm" tulis "sendok makan", "sdt" tulis "sendok teh", "gls" tulis "gelas", "btr" tulis "butir").
10. Gunakan bahasa Indonesia yang natural, hangat, jelas, dan rapi.
SYS;

        $contents = [];
        foreach (array_slice($recentHistory, -6) as $msg) {
            $contents[] = [
                'role' => $msg['role'] === 'assistant' ? 'model' : 'user',
                'parts' => [['text' => $msg['content']]],
            ];
        }
        $contents[] = [
            'role' => 'user',
            'parts' => [[
                'text' => "REFERENSI_GIZI:\n{$contextJson}\n\nPERTANYAAN_USER:\n{$userMessage}",
            ]],
        ];

        $response = $this->postGenerateContent([
            'systemInstruction' => ['parts' => [['text' => $systemInstruction]]],
            'contents' => $contents,
            'generationConfig' => [
                'temperature' => 0.0,
                'maxOutputTokens' => 1024,
            ],
        ]);

        if (!$response || !$response->successful()) {
            $status = $response ? $response->status() : 504;
            return [
                'reply' => "Layanan Asisten Gizi sedang sibuk ({$status}). Silakan coba beberapa saat lagi.",
                'citations' => $groundedContext['citations'] ?? [],
            ];
        }

        $parts = data_get($response->json(), 'candidates.0.content.parts', []);
        $textChunks = [];
        foreach ($parts as $part) {
            if (!empty($part['thought'])) {
                continue;
            }
            if (isset($part['text']) && is_string($part['text'])) {
                $textChunks[] = $part['text'];
            }
        }
        $reply = trim(implode('', $textChunks)) ?: 'Maaf, tidak ada respons dari AI.';

        return [
            'reply' => $reply,
            'citations' => $groundedContext['citations'] ?? [],
        ];
    }
}
