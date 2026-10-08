<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Nama item hasil impor Excel memuat spesifikasi, bisa lebih dari 255 karakter.
     */
    public function up(): void
    {
        Schema::table('work_items', function (Blueprint $table) {
            $table->text('name')->change();
        });
    }

    public function down(): void
    {
        Schema::table('work_items', function (Blueprint $table) {
            $table->string('name')->change();
        });
    }
};
