<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('indonesian_recipes', function (Blueprint $table) {
            $table->id();
            $table->string('title', 255);
            // Plan A: simpan ingredients saja (tanpa steps) agar hemat RAM & storage 5 GB
            $table->text('ingredients');
            $table->unsignedSmallInteger('num_ingredients')->default(0);

            $table->fullText(['title'], 'ft_recipes_title');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('indonesian_recipes');
    }
};
