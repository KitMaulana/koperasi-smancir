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
        Schema::table('setting_penjualan_seragams', function (Blueprint $table) {
            $table->text('list_jalur')->nullable()->after('is_portal_aktif');
        });

        Schema::table('seragam_wa_settings', function (Blueprint $table) {
            $table->text('list_jalur')->nullable()->after('template_penolakan_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('setting_penjualan_seragams', function (Blueprint $table) {
            $table->dropColumn('list_jalur');
        });

        Schema::table('seragam_wa_settings', function (Blueprint $table) {
            $table->dropColumn('list_jalur');
        });
    }
};
