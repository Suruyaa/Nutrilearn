<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (!Schema::hasColumn('users', 'skip_guided_tour')) {
                $table->boolean('skip_guided_tour')->default(false)->after('onboarding_completed_at');
            }
            if (!Schema::hasColumn('users', 'compose_tour_completed_at')) {
                $table->timestamp('compose_tour_completed_at')->nullable()->after('skip_guided_tour');
            }
        });

        // Akun lama yang sudah selesai onboarding juga otomatis dianggap selesai compose tour.
        DB::table('users')
            ->whereNotNull('onboarding_completed_at')
            ->whereNull('compose_tour_completed_at')
            ->update(['compose_tour_completed_at' => now()]);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(
                ['skip_guided_tour', 'compose_tour_completed_at'],
                fn (string $c) => Schema::hasColumn('users', $c)
            );
            if (!empty($cols)) {
                $table->dropColumn($cols);
            }
        });
    }
};
