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

        // MariaDB FULLTEXT search ranked: exact/prefix match first, then complete TKPI 2019 Cetak rows before Panganku
        $results = static::query()
            ->select($columns)
            ->whereRaw('MATCH(nama_pangan, nama_latin, kelompok) AGAINST(? IN NATURAL LANGUAGE MODE)', [$query])
            ->orderByRaw(
                "CASE WHEN LOWER(nama_pangan) = ? THEN 0 WHEN LOWER(nama_pangan) LIKE ? THEN 1 ELSE 2 END, CASE WHEN sumber_data LIKE 'TKPI%' THEN 0 ELSE 1 END, LENGTH(nama_pangan) ASC",
                [$lower, $lower . '%']
            )
            ->limit($limit)
            ->get();

        if ($results->isEmpty()) {
            $results = static::query()
                ->select($columns)
                ->where('nama_pangan', 'LIKE', "%{$query}%")
                ->orWhere('kode_pangan', 'LIKE', "{$query}%")
                ->orderByRaw(
                    "CASE WHEN LOWER(nama_pangan) = ? THEN 0 WHEN LOWER(nama_pangan) LIKE ? THEN 1 ELSE 2 END, CASE WHEN sumber_data LIKE 'TKPI%' THEN 0 ELSE 1 END, LENGTH(nama_pangan) ASC",
                    [$lower, $lower . '%']
                )
                ->limit($limit)
                ->get();
        }

        return $results;
    }
}
