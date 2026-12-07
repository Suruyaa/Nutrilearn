<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('foods_nutrisurvey');
    }

    public function down(): void
    {
        // Deprecated unused table from binary indo.fta extraction
    }
};
