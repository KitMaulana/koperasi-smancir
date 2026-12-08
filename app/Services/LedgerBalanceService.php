<?php

namespace App\Services;

use App\Models\AccountingJournalDetail;
use Carbon\Carbon;

/**
 * Saldo buku besar per akun pada suatu tanggal, dengan prinsip "saldo dibawa ke tahun berikutnya" (roll-forward).
 *
 * Untuk setiap akun dicari JANGKAR: tahun terakhir (<= tahun tanggal laporan) yang punya baris jurnal Saldo Awal
 * (is_opening) untuk akun tersebut.
 *   - Ada jangkar Y0  : saldo = Saldo Awal Y0 + seluruh jurnal biasa 1 Jan Y0 s/d tanggal laporan.
 *                       Riwayat sebelum Y0 diabaikan (sudah terwakili oleh Saldo Awal). Tahun-tahun sesudah Y0
 *                       otomatis menyambung dari saldo akhir tahun sebelumnya, tanpa perlu mengisi Saldo Awal lagi.
 *   - Tanpa jangkar   : saldo = akumulasi seluruh jurnal s/d tanggal laporan (perilaku lama).
 *
 * Jurnal penutup tahun laporan dikecualikan (SHU tahun berjalan ditampilkan terpisah); jurnal penutup tahun-tahun
 * sebelumnya ikut dihitung sehingga Pendapatan/Beban tahun lalu yang sudah ditutup bernilai nol.
 *
 * Global scope model (pengecualian Admin/Operator) tetap aktif, sama seperti laporan lain.
 */
class LedgerBalanceService
{
    /**
     * Jumlah debit/kredit mentah per akun s/d $asOf (inklusif, per hari).
     *
     * @param  array<int>|null  $accountIds  null = semua akun
     * @param  bool  $excludeAsOfYearClosing  false = jurnal penutup tahun $asOf ikut dihitung (dipakai untuk posisi
     *                                        "sebelum 1 Januari" tahun berikutnya, mis. Modal Awal Perubahan Ekuitas)
     * @return array<int, array{d: float, c: float, anchor: int|null}>
     */
    public function sumsAsOf(Carbon $asOf, ?array $accountIds = null, bool $excludeAsOfYearClosing = true): array
    {
        $year = (int) $asOf->year;

        return $this->compute($year, '<=', $asOf->toDateString(), $excludeAsOfYearClosing ? $year : null, $accountIds);
    }

    /**
     * Posisi sesaat SEBELUM $start (eksklusif), dengan jangkar Saldo Awal <= tahun $start.
     * Untuk $start = 1 Januari tahun T hasilnya tepat Saldo Awal T (bila ada), bukan saldo akhir T-1 versi riwayat.
     * Dipakai sebagai "posisi awal periode".
     *
     * @return array<int, array{d: float, c: float, anchor: int|null}>
     */
    public function sumsBefore(Carbon $start, ?array $accountIds = null): array
    {
        $year = (int) $start->year;

        return $this->compute($year, '<', $start->toDateString(), $year, $accountIds);
    }

    private function compute(int $year, string $op, string $asOfDate, ?int $closingYear, ?array $accountIds): array
    {
        // 1) Baris Saldo Awal (is_opening) s/d akhir tahun laporan — jumlahnya kecil, diolah di PHP agar portabel.
        $openingRows = $this->detailQuery($accountIds)
            ->where('accounting_journals.is_opening', true)
            ->whereDate('accounting_journals.transaction_date', '<=', $year . '-12-31')
            ->get([
                'accounting_journal_details.accounting_account_id as acc_id',
                'accounting_journals.transaction_date as tdate',
                'accounting_journal_details.debit',
                'accounting_journal_details.credit',
            ]);

        $anchors = [];
        foreach ($openingRows as $r) {
            $y = (int) substr((string) $r->tdate, 0, 4);
            $anchors[$r->acc_id] = max($anchors[$r->acc_id] ?? $y, $y);
        }

        $out = [];
        foreach ($openingRows as $r) {
            if ((int) substr((string) $r->tdate, 0, 4) !== $anchors[$r->acc_id]) {
                continue;
            }
            $out[$r->acc_id] ??= ['d' => 0.0, 'c' => 0.0, 'anchor' => $anchors[$r->acc_id]];
            $out[$r->acc_id]['d'] += (float) $r->debit;
            $out[$r->acc_id]['c'] += (float) $r->credit;
        }

        // 2) Mutasi jurnal biasa: per kelompok jangkar (mulai 1 Jan Y0), akun tanpa jangkar dari awal riwayat.
        $groups = [];
        foreach ($anchors as $accId => $y0) {
            $groups[$y0][] = $accId;
        }

        foreach ($groups as $y0 => $ids) {
            $rows = $this->movementQuery($op, $asOfDate, $closingYear, $ids)
                ->whereDate('accounting_journals.transaction_date', '>=', $y0 . '-01-01')
                ->get();
            foreach ($rows as $m) {
                $out[$m->acc_id]['d'] += (float) $m->sum_d;
                $out[$m->acc_id]['c'] += (float) $m->sum_c;
            }
        }

        $unanchored = $this->movementQuery($op, $asOfDate, $closingYear, $accountIds);
        if (!empty($anchors)) {
            $unanchored->whereNotIn('accounting_journal_details.accounting_account_id', array_keys($anchors));
        }
        foreach ($unanchored->get() as $m) {
            $out[$m->acc_id] = ['d' => (float) $m->sum_d, 'c' => (float) $m->sum_c, 'anchor' => null];
        }

        return $out;
    }

    /**
     * Saldo Debit − Kredit satu akun pada $asOf, beserta tahun jangkarnya.
     *
     * @return array{saldo: float, anchor: int|null}
     */
    public function debitBalance(int $accountId, Carbon $asOf): array
    {
        $s = $this->sumsAsOf($asOf, [$accountId])[$accountId] ?? ['d' => 0.0, 'c' => 0.0, 'anchor' => null];

        return ['saldo' => $s['d'] - $s['c'], 'anchor' => $s['anchor']];
    }

    /**
     * Saldo Debit − Kredit satu akun sesaat sebelum $start (lihat sumsBefore).
     *
     * @return array{saldo: float, anchor: int|null}
     */
    public function debitBalanceBefore(int $accountId, Carbon $start): array
    {
        $s = $this->sumsBefore($start, [$accountId])[$accountId] ?? ['d' => 0.0, 'c' => 0.0, 'anchor' => null];

        return ['saldo' => $s['d'] - $s['c'], 'anchor' => $s['anchor']];
    }

    /**
     * Saldo Awal (Debit − Kredit) akun pada tahun jangkar $year, atau null bila tahun itu tidak punya Saldo Awal akun tsb.
     */
    public function openingDebitBalance(int $accountId, int $year): ?float
    {
        $row = $this->detailQuery([$accountId])
            ->where('accounting_journals.is_opening', true)
            ->whereYear('accounting_journals.transaction_date', $year)
            ->selectRaw('COUNT(*) as cnt, SUM(debit) as sum_d, SUM(credit) as sum_c')
            ->first();

        return ($row && (int) $row->cnt > 0) ? (float) $row->sum_d - (float) $row->sum_c : null;
    }

    /**
     * Tahun jangkar Saldo Awal terakhir (<= $year) untuk satu akun, atau null.
     */
    public function anchorYear(int $accountId, int $year): ?int
    {
        $date = $this->detailQuery([$accountId])
            ->where('accounting_journals.is_opening', true)
            ->whereDate('accounting_journals.transaction_date', '<=', $year . '-12-31')
            ->max('accounting_journals.transaction_date');

        return $date ? (int) substr((string) $date, 0, 4) : null;
    }

    private function detailQuery(?array $accountIds)
    {
        $q = AccountingJournalDetail::join('accounting_journals', 'accounting_journal_details.accounting_journal_id', '=', 'accounting_journals.id');
        if ($accountIds !== null) {
            $q->whereIn('accounting_journal_details.accounting_account_id', $accountIds);
        }

        return $q;
    }

    private function movementQuery(string $op, string $asOfDate, ?int $closingYear, ?array $accountIds)
    {
        $q = $this->detailQuery($accountIds)
            ->where('accounting_journals.is_opening', false)
            ->whereDate('accounting_journals.transaction_date', $op, $asOfDate);

        if ($closingYear !== null) {
            $q->where(function ($w) use ($closingYear) {
                $w->whereNull('accounting_journals.source_model')
                    ->orWhere('accounting_journals.source_model', '!=', 'Closing')
                    ->orWhereYear('accounting_journals.transaction_date', '!=', $closingYear);
            });
        }

        return $q->selectRaw('accounting_journal_details.accounting_account_id as acc_id, SUM(debit) as sum_d, SUM(credit) as sum_c')
            ->groupBy('accounting_journal_details.accounting_account_id');
    }
}
