<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class RateLimitService
{
    public function checkAndIncrement(string $userKey, string $feature, ?int $userId = null): array
    {
        $limit = $feature === 'scan'
            ? (int) config('nutrilearn.limits.daily_scan', 15)
            : (int) config('nutrilearn.limits.daily_chat', 30);

        $today = now()->toDateString();

        $row = DB::table('api_usage_logs')
            ->where('user_key', $userKey)
            ->where('feature', $feature)
            ->where('usage_date', $today)
            ->first();

        $current = $row ? (int) $row->count : 0;
        if ($current >= $limit) {
            return [
                'allowed' => false,
                'used' => $current,
                'limit' => $limit,
            ];
        }

        if ($row) {
            DB::table('api_usage_logs')->where('id', $row->id)->update([
                'user_id' => $userId ?? $row->user_id,
                'count' => $current + 1,
                'updated_at' => now(),
            ]);
        } else {
            DB::table('api_usage_logs')->insert([
                'user_id' => $userId,
                'user_key' => $userKey,
                'feature' => $feature,
                'usage_date' => $today,
                'count' => 1,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        return [
            'allowed' => true,
            'used' => $current + 1,
            'limit' => $limit,
        ];
    }
}
