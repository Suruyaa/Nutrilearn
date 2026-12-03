<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foods_nutrisurvey', function (Blueprint $table) {
            $table->id();
            $table->string('kode_ns', 32)->unique();
            $table->string('nama_pangan', 255);
            $table->decimal('energi_kkal', 8, 2)->nullable();
            $table->decimal('air_g', 8, 2)->nullable();
            $table->decimal('protein_g', 8, 2)->nullable();
            $table->decimal('lemak_g', 8, 2)->nullable();
            $table->decimal('karbohidrat_g', 8, 2)->nullable();
            $table->decimal('serat_g', 8, 2)->nullable();
            $table->decimal('kalsium_mg', 10, 2)->nullable();
            $table->decimal('fosfor_mg', 10, 2)->nullable();
            $table->decimal('besi_mg', 10, 2)->nullable();
            $table->decimal('natrium_mg', 10, 2)->nullable();
            $table->decimal('kalium_mg', 10, 2)->nullable();
            $table->decimal('vit_a_mcg', 10, 2)->nullable();
            $table->decimal('vit_c_mg', 10, 2)->nullable();
            $table->string('tkpi_match_kode', 32)->nullable()->index();

            $table->fullText(['nama_pangan'], 'ft_foods_ns_search');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foods_nutrisurvey');
    }
};
