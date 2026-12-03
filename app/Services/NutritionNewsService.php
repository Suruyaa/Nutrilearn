<?php

namespace App\Services;

use Carbon\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class NutritionNewsService
{
    private const CACHE_TTL_HOURS = 4;
    private const MAX_ITEMS = 5;

    public const CATEGORIES = [
        'gizi' => [
            'label' => 'Gizi',
            'tag' => 'Gizi & Nutrisi',
            'badgeClass' => 'bg-emerald-50 text-emerald-700',
            'query' => 'gizi+OR+nutrisi+kemenkes+indonesia',
        ],
        'stunting' => [
            'label' => 'Stunting',
            'tag' => 'Gizi Masyarakat',
            'badgeClass' => 'bg-blue-50 text-[#2536B8]',
            'query' => 'stunting+OR+"makan+bergizi"+anak+indonesia',
        ],
        'diet' => [
            'label' => 'Diet & Pangan',
            'tag' => 'Diet & Pangan',
            'badgeClass' => 'bg-amber-50 text-amber-700',
            'query' => 'diet+sehat+OR+protein+OR+serat+makanan+indonesia',
        ],
        'klinis' => [
            'label' => 'Klinis',
            'tag' => 'Gizi Klinis',
            'badgeClass' => 'bg-rose-50 text-rose-700',
            'query' => 'hipertensi+OR+diabetes+OR+kolesterol+gula+garam+indonesia',
        ],
    ];

    public function categories(): array
    {
        $list = [];
        foreach (self::CATEGORIES as $key => $meta) {
            $list[] = [
                'key' => $key,
                'label' => $meta['label'],
            ];
        }
        return $list;
    }

    public function getLatestNews(string $category = 'gizi'): array
    {
        if (!array_key_exists($category, self::CATEGORIES)) {
            $category = 'gizi';
        }

        if (app()->runningUnitTests()) {
            return $this->fallbackNews($category);
        }

        $meta = self::CATEGORIES[$category];
        $cacheKey = 'nutrilearn:nutrition_news:v2:' . $category;

        return Cache::remember($cacheKey, now()->addHours(self::CACHE_TTL_HOURS), function () use ($category, $meta) {
            $url = 'https://news.google.com/rss/search?q=' . $meta['query'] . '&hl=id&gl=ID&ceid=ID:id';
            $items = $this->fetchRss($url, $meta['tag'], $meta['badgeClass']);

            if (count($items) >= 2) {
                return array_slice($items, 0, self::MAX_ITEMS);
            }

            return $this->fallbackNews($category);
        });
    }

    private function fetchRss(string $url, string $defaultTag, string $defaultBadgeClass): array
    {
        try {
            $response = Http::timeout(4)
                ->connectTimeout(3)
                ->withHeaders([
                    'User-Agent' => 'Mozilla/5.0 (compatible; NutrilearnUYM/1.0)',
                    'Accept' => 'application/rss+xml, application/xml, text/xml',
                ])
                ->get($url);

            if (!$response->successful()) {
                return [];
            }

            $body = $response->body();
            if ($body === '' || !str_contains($body, '<item>')) {
                return [];
            }

            $prev = libxml_use_internal_errors(true);
            $xml = simplexml_load_string($body, 'SimpleXMLElement', LIBXML_NOCDATA | LIBXML_NONET);
            libxml_clear_errors();
            libxml_use_internal_errors($prev);

            if ($xml === false || !isset($xml->channel->item)) {
                return [];
            }

            $results = [];
            foreach ($xml->channel->item as $item) {
                $rawTitle = trim(html_entity_decode((string) $item->title, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
                $link = trim((string) $item->link);
                $source = trim((string) ($item->source ?? '')) ?: 'Berita Kesehatan';

                if ($rawTitle === '' || !Str::startsWith($link, ['https://', 'http://'])) {
                    continue;
                }

                $title = $rawTitle;
                if ($source !== '' && Str::endsWith($title, ' - ' . $source)) {
                    $title = trim(Str::beforeLast($title, ' - ' . $source));
                }

                $rawDesc = html_entity_decode(strip_tags((string) $item->description), ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $rawDesc = preg_replace('/\s+/', ' ', trim($rawDesc));
                if ($source !== '' && Str::endsWith($rawDesc, $source)) {
                    $rawDesc = trim(Str::beforeLast($rawDesc, $source));
                }

                if ($rawDesc === '' || Str::lower($rawDesc) === Str::lower($title) || str_contains(Str::lower($rawDesc), Str::lower(Str::limit($title, 40, '')))) {
                    $summary = 'Liputan terbaru seputar ' . Str::lower($defaultTag) . ' dan kesehatan masyarakat di Indonesia dari ' . $source . '.';
                } else {
                    $summary = Str::limit($rawDesc, 185, '…');
                }

                $pubDate = trim((string) $item->pubDate);
                $formattedDate = 'Terbaru';
                if ($pubDate !== '') {
                    try {
                        $formattedDate = Carbon::parse($pubDate)
                            ->timezone('Asia/Jakarta')
                            ->locale('id')
                            ->translatedFormat('d M Y');
                    } catch (\Throwable $e) {
                        $formattedDate = 'Terbaru';
                    }
                }

                $results[] = [
                    'tag' => $defaultTag,
                    'badgeClass' => $defaultBadgeClass,
                    'source' => Str::limit($source, 28, '…'),
                    'title' => Str::limit($title, 110, '…'),
                    'summary' => $summary,
                    'highlight' => $formattedDate,
                    'url' => $link,
                ];

                if (count($results) >= self::MAX_ITEMS) {
                    break;
                }
            }

            return $results;
        } catch (\Throwable $e) {
            return [];
        }
    }

    public function fallbackNews(string $category = 'gizi'): array
    {
        $all = [
            'gizi' => [
                [
                    'tag' => 'Gizi & Nutrisi',
                    'badgeClass' => 'bg-emerald-50 text-emerald-700',
                    'source' => 'Kemenkes RI',
                    'title' => 'Terapkan Prinsip "Isi Piringku" di Setiap Waktu Makan',
                    'summary' => 'Setengah piring sebaiknya diisi sayuran dan buah-buahan, sementara setengah lainnya berisi makanan pokok serta lauk pauk sumber protein hewani dan nabati.',
                    'highlight' => '50% Sayur & Buah • 50% Pokok & Lauk',
                    'url' => null,
                ],
                [
                    'tag' => 'Gizi & Nutrisi',
                    'badgeClass' => 'bg-emerald-50 text-emerald-700',
                    'source' => 'AKG Permenkes 2019',
                    'title' => 'Cukupi Serat, Zat Besi, dan Folat untuk Produktivitas',
                    'summary' => 'Mahasiswa usia 19–29 tahun membutuhkan 32–37 gram serat per hari serta asupan zat besi dan folat yang memadai untuk menjaga konsentrasi belajar.',
                    'highlight' => 'Serat: 32–37 g • Folat: 400 mcg',
                    'url' => null,
                ],
            ],
            'stunting' => [
                [
                    'tag' => 'Gizi Masyarakat',
                    'badgeClass' => 'bg-blue-50 text-[#2536B8]',
                    'source' => 'Kemenkes RI',
                    'title' => 'Pencegahan Stunting Dimulai Sejak 1.000 Hari Pertama Kehidupan',
                    'summary' => 'Pemenuhan protein hewani harian pada ibu hamil dan balita berperan penting mencegah gangguan pertumbuhan kronis.',
                    'highlight' => 'Fokus 1.000 HPK & Protein Hewani',
                    'url' => null,
                ],
            ],
            'diet' => [
                [
                    'tag' => 'Diet & Pangan',
                    'badgeClass' => 'bg-amber-50 text-amber-700',
                    'source' => 'DBMP PERSAGI',
                    'title' => 'Variasikan Menu Tanpa Merusak Target Kalori',
                    'summary' => 'Dengan daftar penukar DBMP, 1 porsi nasi (100 g) dapat ditukar setara dengan kentang (210 g) atau jagung segar (120 g) tanpa mengubah keseimbangan karbohidrat.',
                    'highlight' => '1 Penukar Karbo = 175 kkal',
                    'url' => null,
                ],
            ],
            'klinis' => [
                [
                    'tag' => 'Gizi Klinis',
                    'badgeClass' => 'bg-rose-50 text-rose-700',
                    'source' => 'AKG Permenkes 2019',
                    'title' => 'Kendalikan Asupan Natrium Maksimal 1.500 mg per Hari',
                    'summary' => 'Konsumsi natrium berlebih dari bumbu instan, kecap, dan makanan olahan menjadi pemicu utama hipertensi. Seimbangkan dengan kalium dari sayur dan buah.',
                    'highlight' => 'Target Dewasa: 1.500 mg Na / hari',
                    'url' => null,
                ],
            ],
        ];

        return $all[$category] ?? $all['gizi'];
    }
}
