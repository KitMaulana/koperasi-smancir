<?php

namespace App\Support;

/** Ringkasan penyebab selisih Neraca Lajur vs Buku Besar Pembantu, untuk layar, PDF, dan Excel. */
class KeteranganSelisih
{
    private const KATEGORI = [
        'saldo_awal_override' => 'Saldo Awal tahun buku berbeda dari total histori anggota sebelum tahun buku',
        'non_guru_member' => 'Transaksi anggota bukan guru yang masuk ke akun guru',
        'dana_transit_exclude' => 'Transaksi dikecualikan di Dana Transit sehingga hanya tercatat di satu sisi',
        'source_journal_mismatch' => 'Jurnal tidak sama dengan data simpanan/pinjaman/angsuran',
        'corrupted_topup_dana_cair' => 'Data dana cair top-up pinjaman tidak konsisten',
        'date_cutoff_mismatch' => 'Tanggal jurnal dan tanggal data asal berbeda periode',
        'orphan_journal' => 'Jurnal tanpa data asal (data sudah dihapus)',
        'direct_gl_journal' => 'Jurnal langsung ke Buku Besar tanpa data simpanan/pinjaman anggota',
    ];

    /** Total dampak per jenis penyebab untuk satu akun; temuan yang tidak berdampak pada angka dilewati. */
    public static function ringkas(array $items): array
    {
        return collect($items)
            ->filter(fn ($i) => abs($i['impact']) >= 0.01)
            ->groupBy('category')
            ->map(fn ($grup, $kategori) => [
                'label' => self::KATEGORI[$kategori] ?? $kategori,
                'jumlah' => $grup->count(),
                'impact' => round($grup->sum('impact'), 2),
            ])
            ->values()
            ->all();
    }

    /** Rupiah bertanda, contoh: +Rp 25.000 atau -Rp 73.553.000. */
    public static function rupiah(float $nilai): string
    {
        return ($nilai > 0 ? '+' : ($nilai < 0 ? '-' : '')) . 'Rp ' . number_format(abs($nilai), 0, ',', '.');
    }
}
