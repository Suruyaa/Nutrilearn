<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FoodTkpi extends Model
{
    protected $table = 'foods_tkpi';
    public $timestamps = false;
    protected $guarded = [];

    public static function search(string $query, int $limit = 15, array $columns = ['*'])
    {
        $query = trim($query);
        if ($query === '') {
            return static::query()->select($columns)->limit($limit)->get();
        }

        $lower = mb_strtolower($query);
        $tokens = array_values(array_unique(array_filter(
            preg_split('/[^\p{L}\p{N}]+/u', $lower, -1, PREG_SPLIT_NO_EMPTY) ?: [],
            fn (string $t) => mb_strlen($t) >= 2
        )));
        $tokens = array_slice($tokens, 0, 6);

        $normName = "CONCAT(' ', REPLACE(REPLACE(REPLACE(REPLACE(REPLACE(LOWER(nama_pangan), ',', ' '), '/', ' '), '(', ' '), ')', ' '), '-', ' '), ' ')";

        $tokenScoreParts = [];
        $tokenScoreBindings = [];
        $allWholeWordParts = [];
        $allWholeWordBindings = [];
        $anyNameMatchParts = [];
        $anyNameMatchBindings = [];

        foreach ($tokens as $tok) {
            $tokenScoreParts[] = "(CASE WHEN {$normName} LIKE ? THEN 10 WHEN {$normName} LIKE ? THEN 4 WHEN LOWER(nama_pangan) LIKE ? THEN 1 ELSE 0 END)";
            $tokenScoreBindings[] = '% ' . $tok . ' %';
            $tokenScoreBindings[] = '% ' . $tok . '%';
            $tokenScoreBindings[] = '%' . $tok . '%';

            $allWholeWordParts[] = "({$normName} LIKE ?)";
            $allWholeWordBindings[] = '% ' . $tok . ' %';

            $anyNameMatchParts[] = "(LOWER(nama_pangan) LIKE ?)";
            $anyNameMatchBindings[] = '%' . $tok . '%';
        }

        $hasTokens = count($tokens) > 0;
        $tokenScoreSql = $hasTokens ? implode(' + ', $tokenScoreParts) : '0';
        $allWholeWordSql = $hasTokens ? ('CASE WHEN ' . implode(' AND ', $allWholeWordParts) . ' THEN 0 ELSE 1 END') : '1';
        $anyNameMatchSql = $hasTokens ? ('CASE WHEN ' . implode(' OR ', $anyNameMatchParts) . ' THEN 0 ELSE 1 END') : '0';

        // Exact match, base TKPI comma entry (e.g. "Kacang tanah, ..."), prefix match, then fallback.
        $exactOrPrefixSql = 'CASE WHEN LOWER(nama_pangan) = ? THEN 0 WHEN LOWER(nama_pangan) LIKE ? THEN 1 WHEN LOWER(nama_pangan) LIKE ? THEN 2 ELSE 3 END';
        $exactOrPrefixBindings = [$lower, $lower . ',%', $lower . '%'];

        $orderSql = implode(', ', [
            $anyNameMatchSql,
            $allWholeWordSql,
            "({$tokenScoreSql}) DESC",
            $exactOrPrefixSql,
            "CASE WHEN sumber_data LIKE 'TKPI%' THEN 0 ELSE 1 END",
            'LENGTH(nama_pangan) ASC',
        ]);

        $orderBindings = array_merge(
            $anyNameMatchBindings,
            $allWholeWordBindings,
            $tokenScoreBindings,
            $exactOrPrefixBindings
        );

        // Tier 1: Strict AND word-prefix match on nama_pangan so multi-word queries
        // like "sate ayam" return only "Sate ayam" (not "Mie ayam" or "Sate Bandeng").
        if ($hasTokens) {
            $results = static::query()
                ->select($columns)
                ->where(function ($q) use ($tokens, $normName) {
                    foreach ($tokens as $tok) {
                        $q->whereRaw("{$normName} LIKE ?", ['% ' . $tok . '%']);
                    }
                })
                ->orderByRaw($orderSql, $orderBindings)
                ->limit($limit)
                ->get();

            if ($results->isNotEmpty()) {
                return $results;
            }
        }

        // Tier 2: Relaxed fallback (kode_pangan, substring, or FULLTEXT) only when strict AND has no rows.
        $results = static::query()
            ->select($columns)
            ->where(function ($q) use ($query) {
                $q->where('kode_pangan', 'LIKE', "{$query}%")
                    ->orWhereRaw('MATCH(nama_pangan, nama_latin, kelompok) AGAINST(? IN NATURAL LANGUAGE MODE)', [$query]);
            })
            ->orderByRaw($orderSql, $orderBindings)
            ->limit($limit)
            ->get();

        if ($results->isEmpty()) {
            $results = static::query()
                ->select($columns)
                ->where(function ($q) use ($query, $tokens) {
                    $q->where('nama_pangan', 'LIKE', "%{$query}%")
                        ->orWhere('kode_pangan', 'LIKE', "{$query}%");
                    foreach ($tokens as $tok) {
                        $q->orWhereRaw('LOWER(nama_pangan) LIKE ?', ['%' . $tok . '%']);
                    }
                })
                ->orderByRaw($orderSql, $orderBindings)
                ->limit($limit)
                ->get();
        }

        return $results;
    }
}
