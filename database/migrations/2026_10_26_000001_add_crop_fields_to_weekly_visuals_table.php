<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('weekly_visuals', function (Blueprint $table) {
            // Uncropped upload, kept so the crop can be re-adjusted later
            $table->string('original_path')->nullable()->after('image_path');
            // Last crop box {x, y, width, height, rotate}; null = auto center crop
            $table->json('crop_data')->nullable()->after('original_path');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('weekly_visuals', function (Blueprint $table) {
            $table->dropColumn(['original_path', 'crop_data']);
        });
    }
};
