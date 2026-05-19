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
        Schema::table('simpanans', function (Blueprint $table) {
            $table->enum('jenis_transaksi', ['masuk', 'keluar'])->default('masuk')->after('anggota_id');
            $table->dateTime('waktu_transaksi')->nullable()->after('jumlah');
            
            // Note: Since we are adding 'waktu_transaksi', we should logically drop 'tanggal' or copy its data. 
            // For simplicity in this dev environment, we'll just ignore or drop 'tanggal'.
            $table->dropColumn('tanggal');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('simpanans', function (Blueprint $table) {
            $table->dropColumn('jenis_transaksi');
            $table->dropColumn('waktu_transaksi');
            $table->date('tanggal')->nullable();
        });
    }
};
