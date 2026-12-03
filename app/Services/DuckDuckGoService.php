<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class DuckDuckGoService
{
    /**
     * Tier-2 fallback search via DuckDuckGo Instant Answer / HTML lite (strict 5s timeout).
     * Never overrides TKPI/AKG numbers — only for discovering unknown dish ingredients or general nutrition context.
     */
    public function search(string $query, int $maxResults = 3): array
    {
        try {
            $resp = Http::timeout(5)
                ->withHeaders(['User-Agent' => 'Nutrilearn-UYM/1.0'])
                ->get('https://api.duckduckgo.com/', [
                    'q' => $query,
                    'format' => 'json',
                    'no_html' => 1,
                    'skip_disambig' => 1,
                ]);

            if (!$resp->successful()) {
                return [];
            }

            $data = $resp->json();
            $results = [];

            if (!empty($data['AbstractText'])) {
                $results[] = [
                    'title' => $data['Heading'] ?? $query,
                    'snippet' => $data['AbstractText'],
                    'url' => $data['AbstractURL'] ?? 'https://duckduckgo.com',
                ];
            }

            foreach ($data['RelatedTopics'] ?? [] as $topic) {
                if (count($results) >= $maxResults) {
                    break;
                }
                if (!empty($topic['Text']) && !empty($topic['FirstURL'])) {
                    $results[] = [
                        'title' => $query,
                        'snippet' => $topic['Text'],
                        'url' => $topic['FirstURL'],
                    ];
                }
            }

            return $results;
        } catch (\Throwable $e) {
            return [];
        }
    }
}
