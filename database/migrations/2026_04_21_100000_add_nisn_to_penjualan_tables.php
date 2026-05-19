<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->string('nisn', 20)->nullable()->after('nama_siswa');
        });

        Schema::table('penjualan_moduls', function (Blueprint $table) {
            $table->string('nisn', 20)->nullable()->after('nama_siswa');
        });
    }

    public function down(): void
    {
        Schema::table('penjualan_seragams', function (Blueprint $table) {
            $table->dropColumn('nisn');
        });

        Schema::table('penjualan_moduls', function (Blueprint $table) {
            $table->dropColumn('nisn');
        });
    }
};
