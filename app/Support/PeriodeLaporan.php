<?php

namespace App\Support;

use Carbon\Carbon;

/** Penulisan periode dan tanggal pada kop laporan (PDF/Excel), dalam Bahasa Indonesia. */
class PeriodeLaporan
{
    private const BULAN = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April', 5 => 'Mei', 6 => 'Juni',
        7 => 'Juli', 8 => 'Agustus', 9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember',
    ];

    public static function bulan(int $bulan): string
    {
        return self::BULAN[$bulan];
    }

    /** Contoh: 13 Desember 2026. */
    public static function tanggal($waktu): string
    {
        $t = Carbon::parse($waktu);

        return $t->day . ' ' . self::bulan($t->month) . ' ' . $t->year;
    }

    /** Tanggal terakhir periode: akhir bulan terpilih, atau 31 Desember bila setahun penuh. */
    public static function akhir($tahun, $bulan = null): string
    {
        return self::tanggal(Carbon::create((int) $tahun, (int) ($bulan ?: 12), 1)->endOfMonth());
    }

    /** Laporan berjalan (SHU, ekuitas): angka dikumpulkan sejak 1 Januari. */
    public static function berjalan($tahun, $bulan = null): string
    {
        return 'Periode: 1 Januari s/d ' . self::akhir($tahun, $bulan);
    }

    /** Laporan berfilter tanggal mulai/akhir (jurnal, buku besar). */
    public static function rentang($mulai = null, $akhir = null): string
    {
        if (!$mulai && !$akhir) {
            return 'Seluruh Periode';
        }

        return 'Periode: ' . ($mulai ? self::tanggal($mulai) : 'Awal') . ' s/d ' . ($akhir ? self::tanggal($akhir) : 'Sekarang');
    }
}
