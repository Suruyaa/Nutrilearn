<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('akg_standards', function (Blueprint $table) {
            $table->id();
            $table->string('kategori', 80)->index();
            $table->string('kelompok_umur', 80);
            $table->decimal('berat_badan_kg', 6, 2)->nullable();
            $table->decimal('tinggi_badan_cm', 6, 2)->nullable();
            $table->decimal('energi_kkal', 8, 2)->nullable();
            $table->decimal('protein_g', 8, 2)->nullable();
            $table->decimal('lemak_total_g', 8, 2)->nullable();
            $table->decimal('lemak_omega6_g', 8, 2)->nullable();
            $table->decimal('lemak_omega3_g', 8, 2)->nullable();
            $table->decimal('karbohidrat_g', 8, 2)->nullable();
            $table->decimal('serat_g', 8, 2)->nullable();
            $table->decimal('air_ml', 8, 2)->nullable();
            $table->decimal('vit_a_re', 8, 2)->nullable();
            $table->decimal('vit_d_mcg', 8, 2)->nullable();
            $table->decimal('vit_e_mcg', 8, 2)->nullable();
            $table->decimal('vit_k_mcg', 8, 2)->nullable();
            $table->decimal('vit_b1_mg', 8, 3)->nullable();
            $table->decimal('vit_b2_mg', 8, 3)->nullable();
            $table->decimal('vit_b3_mg', 8, 2)->nullable();
            $table->decimal('vit_b5_mg', 8, 2)->nullable();
            $table->decimal('vit_b6_mg', 8, 3)->nullable();
            $table->decimal('vit_b7_mcg', 8, 2)->nullable();
            $table->decimal('vit_b9_mcg', 8, 2)->nullable();
            $table->decimal('vit_b12_mcg', 8, 2)->nullable();
            $table->decimal('kolin_mg', 8, 2)->nullable();
            $table->decimal('vit_c_mg', 8, 2)->nullable();
            $table->decimal('kalsium_mg', 10, 2)->nullable();
            $table->decimal('fosfor_mg', 10, 2)->nullable();
            $table->decimal('magnesium_mg', 10, 2)->nullable();
            $table->decimal('natrium_mg', 10, 2)->nullable();
            $table->decimal('kalium_mg', 10, 2)->nullable();
            $table->decimal('mangan_mg', 8, 3)->nullable();
            $table->decimal('tembaga_mcg', 10, 2)->nullable();
            $table->decimal('kromium_mcg', 8, 2)->nullable();
            $table->decimal('besi_mg', 8, 2)->nullable();
            $table->decimal('iodium_mcg', 8, 2)->nullable();
            $table->decimal('seng_mg', 8, 2)->nullable();
            $table->decimal('selenium_mcg', 8, 2)->nullable();
            $table->decimal('fluor_mg', 8, 3)->nullable();
            $table->decimal('klor_mg', 10, 2)->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('akg_standards');
    }
};
