<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->enum('jenis_kelamin', ['L', 'P'])->nullable()->after('akg_standard_id');
            $table->unsignedTinyInteger('umur_tahun')->nullable()->after('jenis_kelamin');
            $table->decimal('berat_badan_kg', 5, 2)->nullable()->after('umur_tahun');
            $table->decimal('tinggi_badan_cm', 5, 2)->nullable()->after('berat_badan_kg');
            $table->decimal('lingkar_pinggang_cm', 5, 2)->nullable()->after('tinggi_badan_cm');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'jenis_kelamin',
                'umur_tahun',
                'berat_badan_kg',
                'tinggi_badan_cm',
                'lingkar_pinggang_cm',
            ]);
        });
    }
};
