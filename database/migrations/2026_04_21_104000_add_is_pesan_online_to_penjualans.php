<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->boolean('is_pesan_online')->default(false)->after('beli_paket');
            $table->timestamp('pemesanan_online_at')->nullable()->after('is_pesan_online');
        });

        Schema::table('penjualan_moduls', function (Blueprint $table) {
            $table->boolean('is_pesan_online')->default(false)->after('beli_paket');
            $table->timestamp('pemesanan_online_at')->nullable()->after('is_pesan_online');
        });
    }

    public function down(): void
    {
        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->dropColumn(['is_pesan_online', 'pemesanan_online_at']);
        });

        Schema::table('penjualan_moduls', function (Blueprint $table) {
            $table->dropColumn(['is_pesan_online', 'pemesanan_online_at']);
        });
    }
};
