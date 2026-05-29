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
        Schema::create('seragam_wa_settings', function (Blueprint $blueprint) {
            $blueprint->id();
            $blueprint->text('template_penawaran')->nullable();
            $blueprint->text('template_reminder')->nullable();
            $blueprint->text('template_konfirmasi')->nullable();
            $blueprint->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('seragam_wa_settings');
    }
};
