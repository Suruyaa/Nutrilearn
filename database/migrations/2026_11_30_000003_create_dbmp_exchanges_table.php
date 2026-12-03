<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('dbmp_exchanges', function (Blueprint $table) {
            $table->id();
            $table->string('golongan', 150)->index();
            $table->string('sub_golongan', 100)->nullable();
            $table->decimal('standar_kalori_kkal', 8, 2)->default(0);
            $table->decimal('standar_protein_g', 8, 2)->default(0);
            $table->decimal('standar_lemak_g', 8, 2)->default(0);
            $table->decimal('standar_karbohidrat_g', 8, 2)->default(0);
            $table->string('bahan_makanan', 200);
            $table->decimal('berat_g', 8, 2)->nullable();
            $table->string('urt', 100)->nullable();
            $table->string('keterangan', 100)->nullable();
            $table->boolean('tinggi_natrium')->default(false);
            $table->boolean('tinggi_kalium')->default(false);
            $table->boolean('tinggi_purin')->default(false);
            $table->boolean('tinggi_kolesterol')->default(false);
            $table->string('serat_level', 30)->nullable();

            $table->fullText(['bahan_makanan', 'golongan'], 'ft_dbmp_search');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('dbmp_exchanges');
    }
};
