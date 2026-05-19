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
            $table->text('deskripsi_publik')->nullable()->after('jenis_seragam');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('setting_penjualan_seragams', function (Blueprint $table) {
            $table->dropColumn('deskripsi_publik');
        });
    }
};
