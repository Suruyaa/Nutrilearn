<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meal_logs', function (Blueprint $table) {
            $table->id();
            $table->string('session_key', 64)->index();
            $table->unsignedBigInteger('akg_standard_id')->nullable()->index();
            $table->date('log_date')->index();
            $table->enum('meal_type', ['pagi', 'siang', 'malam', 'selingan'])->default('siang');
            $table->string('dish_name', 200)->nullable();
            $table->string('source', 32)->default('manual'); // manual | scan
            $table->timestamps();
        });

        Schema::create('meal_log_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('meal_log_id')->constrained('meal_logs')->cascadeOnDelete();
            $table->string('kode_pangan', 32)->index();
            $table->string('nama_pangan', 255);
            $table->decimal('berat_g', 8, 2);
            $table->string('urt_label', 100)->nullable();
            $table->decimal('energi_kkal', 10, 2)->default(0);
            $table->decimal('protein_g', 10, 2)->default(0);
            $table->decimal('lemak_g', 10, 2)->default(0);
            $table->decimal('karbohidrat_g', 10, 2)->default(0);
            $table->decimal('serat_g', 10, 2)->default(0);
            $table->decimal('natrium_mg', 10, 2)->default(0);
            $table->decimal('kalium_mg', 10, 2)->default(0);
            $table->json('micronutrients_json')->nullable();
            $table->timestamps();
        });

        Schema::create('verified_dish_memory', function (Blueprint $table) {
            $table->id();
            $table->string('dish_name', 200);
            $table->string('image_path', 255)->nullable();
            $table->text('visual_description')->nullable();
            $table->longText('embedding_json')->nullable(); // float[] untuk PHP cosine similarity
            $table->json('components_json'); // [{kode_pangan, nama_pangan, berat_g, urt}]
            $table->enum('status', ['auto_verified', 'pending_review', 'rejected'])->default('auto_verified')->index();
            $table->unsignedInteger('verified_count')->default(1);
            $table->string('source', 32)->default('user_correction'); // user_correction | auto_enrichment
            $table->text('audit_note')->nullable();
            $table->timestamps();

            $table->fullText(['dish_name'], 'ft_verified_dish_name');
        });

        Schema::create('learning_queue', function (Blueprint $table) {
            $table->id();
            $table->enum('type', ['correction', 'gap'])->index();
            $table->string('dish_name', 200);
            $table->string('image_path', 255)->nullable();
            $table->json('payload_json')->nullable();
            $table->enum('status', ['pending', 'processed', 'failed'])->default('pending')->index();
            $table->text('audit_note')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('chat_messages', function (Blueprint $table) {
            $table->id();
            $table->string('session_key', 64)->index();
            $table->enum('role', ['user', 'assistant']);
            $table->text('content');
            $table->json('citations_json')->nullable();
            $table->timestamps();
        });

        Schema::create('api_usage_logs', function (Blueprint $table) {
            $table->id();
            $table->string('user_key', 64);
            $table->enum('feature', ['scan', 'chat']);
            $table->date('usage_date');
            $table->unsignedInteger('count')->default(0);
            $table->timestamps();

            $table->unique(['user_key', 'feature', 'usage_date'], 'uniq_usage_daily');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('api_usage_logs');
        Schema::dropIfExists('chat_messages');
        Schema::dropIfExists('learning_queue');
        Schema::dropIfExists('verified_dish_memory');
        Schema::dropIfExists('meal_log_items');
        Schema::dropIfExists('meal_logs');
    }
};
