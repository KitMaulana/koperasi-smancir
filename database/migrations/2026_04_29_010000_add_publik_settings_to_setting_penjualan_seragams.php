<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('setting_penjualan_seragams', function (Blueprint $table) {
            $table->string('no_wa_admin')->nullable()->after('deskripsi_publik');
            $table->text('pesan_wa_default')->nullable()->after('no_wa_admin');
            $table->boolean('is_portal_aktif')->default(true)->after('pesan_wa_default');
        });
    }

    public function down(): void
    {
        Schema::table('setting_penjualan_seragams', function (Blueprint $table) {
            $table->dropColumn(['no_wa_admin', 'pesan_wa_default', 'is_portal_aktif']);
        });
    }
};
