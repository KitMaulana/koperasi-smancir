<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('buku_kas_seragams', function (Blueprint $table) {
            $table->renameColumn('tahun_pelajaran', 'tahun_anggaran');
        });

        Schema::table('buku_kas_moduls', function (Blueprint $table) {
            $table->renameColumn('tahun_pelajaran', 'tahun_anggaran');
        });

        // Migrate years from settings & transactions
        $seragamSettingYears = DB::table('setting_penjualan_seragams')->distinct()->pluck('tahun_pelajaran');
        foreach ($seragamSettingYears as $year) {
            if ($year) {
                DB::table('tahun_anggarans')->updateOrInsert(
                    ['tahun' => $year, 'jenis' => 'seragam'],
                    ['is_closed' => false, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        $seragamTxYears = DB::table('buku_kas_seragams')->distinct()->pluck('tahun_anggaran');
        foreach ($seragamTxYears as $year) {
            if ($year) {
                DB::table('tahun_anggarans')->updateOrInsert(
                    ['tahun' => $year, 'jenis' => 'seragam'],
                    ['is_closed' => false, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        $modulSettingYears = DB::table('setting_modul_pelajarans')->distinct()->pluck('tahun_pelajaran');
        foreach ($modulSettingYears as $year) {
            if ($year) {
                DB::table('tahun_anggarans')->updateOrInsert(
                    ['tahun' => $year, 'jenis' => 'modul'],
                    ['is_closed' => false, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }

        $modulTxYears = DB::table('buku_kas_moduls')->distinct()->pluck('tahun_anggaran');
        foreach ($modulTxYears as $year) {
            if ($year) {
                DB::table('tahun_anggarans')->updateOrInsert(
                    ['tahun' => $year, 'jenis' => 'modul'],
                    ['is_closed' => false, 'created_at' => now(), 'updated_at' => now()]
                );
            }
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('buku_kas_seragams', function (Blueprint $table) {
            $table->renameColumn('tahun_anggaran', 'tahun_pelajaran');
        });

        Schema::table('buku_kas_moduls', function (Blueprint $table) {
            $table->renameColumn('tahun_anggaran', 'tahun_pelajaran');
        });
    }
};
