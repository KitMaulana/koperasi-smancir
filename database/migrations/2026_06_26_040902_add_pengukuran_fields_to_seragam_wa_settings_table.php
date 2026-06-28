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
        Schema::table('seragam_wa_settings', function (Blueprint $table) {
            $table->text('template_pengukuran')->nullable()->after('template_penawaran');
            $table->string('template_pengukuran_id')->default('seragam_pengukuran')->after('template_penawaran_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('seragam_wa_settings', function (Blueprint $table) {
            $table->dropColumn(['template_pengukuran', 'template_pengukuran_id']);
        });
    }
};
