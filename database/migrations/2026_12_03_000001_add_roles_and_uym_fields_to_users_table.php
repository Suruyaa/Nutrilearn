<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('username', 64)->nullable()->unique()->after('id'); // NIM / NIDN
            $table->enum('role', ['admin', 'dosen', 'mahasiswa'])->default('mahasiswa')->index()->after('email');
            $table->string('prodi', 100)->nullable()->after('role');
            $table->unsignedBigInteger('akg_standard_id')->nullable()->index()->after('prodi');
            $table->string('auth_provider', 32)->default('local')->after('akg_standard_id');
            $table->string('uym_external_id', 64)->nullable()->index()->after('auth_provider');
        });

        Schema::table('meal_logs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        Schema::table('chat_messages', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });

        Schema::table('api_usage_logs', function (Blueprint $table) {
            $table->foreignId('user_id')->nullable()->after('id')->constrained('users')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('api_usage_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('chat_messages', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('meal_logs', function (Blueprint $table) {
            $table->dropConstrainedForeignId('user_id');
        });
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'username', 'role', 'prodi', 'akg_standard_id', 'auth_provider', 'uym_external_id',
            ]);
        });
    }
};
