<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('foods_tkpi', function (Blueprint $table) {
            $table->id();
            $table->string('kode_pangan', 32)->unique();
            $table->string('nama_pangan', 255);
            $table->string('nama_latin', 255)->nullable();
            $table->string('kelompok', 100)->nullable()->index();
            $table->string('tipe_bahan', 50)->nullable();
            $table->string('sumber_data', 100)->nullable();
            $table->decimal('bdd_persen', 6, 2)->default(100.00);

            // Makro per 100g BDD
            $table->decimal('air_g', 8, 2)->nullable();
            $table->decimal('energi_kkal', 8, 2)->nullable();
            $table->decimal('protein_total_g', 8, 2)->nullable();
            $table->decimal('protein_hewani_g', 8, 2)->nullable();
            $table->decimal('protein_nabati_g', 8, 2)->nullable();
            $table->decimal('lemak_g', 8, 2)->nullable();
            $table->decimal('karbohidrat_g', 8, 2)->nullable();
            $table->decimal('serat_g', 8, 2)->nullable();
            $table->decimal('abu_g', 8, 2)->nullable();

            // Mineral per 100g BDD (termasuk Natrium!)
            $table->decimal('kalsium_mg', 10, 2)->nullable();
            $table->decimal('fosfor_mg', 10, 2)->nullable();
            $table->decimal('besi_mg', 10, 2)->nullable();
            $table->decimal('magnesium_mg', 10, 2)->nullable();
            $table->decimal('natrium_mg', 10, 2)->nullable();
            $table->decimal('kalium_mg', 10, 2)->nullable();
            $table->decimal('tembaga_mg', 10, 3)->nullable();
            $table->decimal('seng_mg', 10, 2)->nullable();
            $table->decimal('selenium_mcg', 10, 2)->nullable();

            // Vitamin per 100g BDD
            $table->decimal('vit_a_mcg', 10, 2)->nullable();
            $table->decimal('retinol_mcg', 10, 2)->nullable();
            $table->decimal('beta_karoten_mcg', 10, 2)->nullable();
            $table->decimal('karoten_total_mcg', 10, 2)->nullable();
            $table->decimal('thiamin_b1_mg', 10, 3)->nullable();
            $table->decimal('riboflavin_b2_mg', 10, 3)->nullable();
            $table->decimal('niasin_b3_mg', 10, 2)->nullable();
            $table->decimal('vit_c_mg', 10, 2)->nullable();
            $table->decimal('folat_mcg', 10, 2)->nullable();
            $table->decimal('asam_folat_mcg', 10, 2)->nullable();
            $table->decimal('dfe_mcg', 10, 2)->nullable();
            $table->decimal('vit_b12_mcg', 10, 2)->nullable();
            $table->decimal('vit_d_mcg', 10, 2)->nullable();
            $table->decimal('vit_e_mg', 10, 2)->nullable();
            $table->decimal('vit_k_mcg', 10, 2)->nullable();

            $table->fullText(['nama_pangan', 'nama_latin', 'kelompok'], 'ft_foods_tkpi_search');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('foods_tkpi');
    }
};
