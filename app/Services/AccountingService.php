<?php

namespace App\Services;

use App\Models\AccountingAccount;
use App\Models\AccountingJournal;
use App\Models\AccountingJournalDetail;

class AccountingService
{
    private function generateReference($prefix)
    {
        $codes = AccountingJournal::withoutGlobalScope('exclude_admin_operator')
            ->where('reference_code', 'like', $prefix . '-%')
            ->pluck('reference_code');

        $maxNumber = 0;
        $pattern = '/^' . preg_quote($prefix, '/') . '-(\d+)$/';
        foreach ($codes as $code) {
            if (preg_match($pattern, (string) $code, $matches)) {
                $num = (int) $matches[1];
                if ($num > $maxNumber) {
                    $maxNumber = $num;
                }
            }
        }

        $nextNumber = $maxNumber + 1;
        do {
            $candidate = $prefix . '-' . str_pad((string) $nextNumber, 4, '0', STR_PAD_LEFT);
            $exists = AccountingJournal::withoutGlobalScope('exclude_admin_operator')
                ->where('reference_code', $candidate)
                ->exists();
            if ($exists) {
                $nextNumber++;
            }
        } while ($exists);

        return $candidate;
    }

    private function getAccountId($code)
    {
        return AccountingAccount::where('code', $code)->value('id');
    }

    public function recordSimpanan($simpanan)
    {
        if (\App\Models\Anggota::isAdminOperatorId($simpanan->anggota_id)) {
            return; // Akun Admin / Operator dikecualikan dari perhitungan akuntansi
        }

        $kasId = $this->getAccountId('1.1.1');
        
        $simpananAccountId = null;
        if ($simpanan->jenis_simpanan == 'wajib') {
            $simpananAccountId = $this->getAccountId('3.1.2');
        } elseif ($simpanan->jenis_simpanan == 'sukarela') {
            $simpananAccountId = $this->getAccountId('2.1.1');
        } elseif ($simpanan->jenis_simpanan == 'pokok') {
            $simpananAccountId = $this->getAccountId('3.1.1');
        }

        if (!$kasId || !$simpananAccountId) return;

        $desc = "Simpanan " . ucfirst($simpanan->jenis_simpanan) . " - " . $simpanan->anggota->nama_anggota;
        
        $journal = AccountingJournal::create([
            'transaction_date' => $simpanan->waktu_transaksi,
            'reference_code' => $this->generateReference('JU'),
            'description' => $desc,
            'source_model' => 'Simpanan',
            'source_id' => $simpanan->id,
            'anggota_id' => $simpanan->anggota_id,
        ]);

        if ($simpanan->jenis_transaksi == 'masuk') {
            // Debit Kas, Kredit Simpanan
            $journal->details()->create([
                'accounting_account_id' => $kasId,
                'debit' => $simpanan->jumlah,
                'credit' => 0
            ]);
            $journal->details()->create([
                'accounting_account_id' => $simpananAccountId,
                'debit' => 0,
                'credit' => $simpanan->jumlah
            ]);
        } else {
            // Debit Simpanan, Kredit Kas
            $journal->details()->create([
                'accounting_account_id' => $simpananAccountId,
                'debit' => $simpanan->jumlah,
                'credit' => 0
            ]);
            $journal->details()->create([
                'accounting_account_id' => $kasId,
                'debit' => 0,
                'credit' => $simpanan->jumlah
            ]);
        }
    }

    public function recordPinjaman($pinjaman)
    {
        if (\App\Models\Anggota::isAdminOperatorId($pinjaman->anggota_id)) {
            return; // Akun Admin / Operator dikecualikan dari perhitungan akuntansi
        }

        $kasId = $this->getAccountId('1.1.1');
        $piutangId = $this->getAccountId('1.1.2');

        if (!$kasId || !$piutangId) return;

        $desc = "Pencairan Pinjaman - " . $pinjaman->anggota->nama_anggota;

        $journal = AccountingJournal::create([
            'transaction_date' => $pinjaman->tanggal_pinjam,
            'reference_code' => $this->generateReference('JU'),
            'description' => $desc,
            'source_model' => 'Pinjaman',
            'source_id' => $pinjaman->id,
            'anggota_id' => $pinjaman->anggota_id,
        ]);

        // Debit Piutang, Kredit Kas
        $journal->details()->create([
            'accounting_account_id' => $piutangId,
            'debit' => $pinjaman->jumlah_pinjam,
            'credit' => 0
        ]);
        $journal->details()->create([
            'accounting_account_id' => $kasId,
            'debit' => 0,
            'credit' => $pinjaman->jumlah_pinjam
        ]);
    }

    /**
     * Record jurnal untuk pinjaman top-up.
     * Hanya dana baru yang dicairkan yang dicatat sebagai pengeluaran kas.
     * Sisa pokok lama digabungkan ke pinjaman baru (tidak ada pengeluaran kas).
     */
    public function recordPinjamanTopup($pinjaman, $danaCair, $sisaPokokLama)
    {
        if (\App\Models\Anggota::isAdminOperatorId($pinjaman->anggota_id)) {
            return; // Akun Admin / Operator dikecualikan dari perhitungan akuntansi
        }

        $kasId = $this->getAccountId('1.1.1');
        $piutangId = $this->getAccountId('1.1.2');

        if (!$kasId || !$piutangId) return;

        $namaAnggota = $pinjaman->anggota->nama_anggota;
        $desc = "Top-Up Pinjaman - " . $namaAnggota . " (Cair: Rp " . number_format($danaCair, 0, ',', '.') . ", Sisa Pokok Lama: Rp " . number_format($sisaPokokLama, 0, ',', '.') . ")";

        $journal = AccountingJournal::create([
            'transaction_date' => $pinjaman->tanggal_pinjam,
            'reference_code' => $this->generateReference('JU'),
            'description' => $desc,
            'source_model' => 'Pinjaman',
            'source_id' => $pinjaman->id,
            'anggota_id' => $pinjaman->anggota_id,
        ]);

        // Debit Piutang hanya dana baru (sisa pokok lama sudah tercatat di piutang pinjaman lama)
        $journal->details()->create([
            'accounting_account_id' => $piutangId,
            'debit' => $danaCair,
            'credit' => 0
        ]);

        // Kredit Kas hanya dana baru yang benar-benar keluar
        $journal->details()->create([
            'accounting_account_id' => $kasId,
            'debit' => 0,
            'credit' => $danaCair
        ]);
    }


    public function recordAngsuran($angsuran)
    {
        $pinjaman = $angsuran->pinjaman;
        if ($pinjaman && \App\Models\Anggota::isAdminOperatorId($pinjaman->anggota_id)) {
            return; // Akun Admin / Operator dikecualikan dari perhitungan akuntansi
        }

        $kasId = $this->getAccountId('1.1.1');
        $piutangId = $this->getAccountId('1.1.2');
        $pendapatanId = $this->getAccountId('4.1.1');

        if (!$kasId || !$piutangId || !$pendapatanId) return;

        $desc = "Pembayaran Angsuran - " . $pinjaman->anggota->nama_anggota;

        $journal = AccountingJournal::create([
            'transaction_date' => $angsuran->waktu_bayar,
            'reference_code' => $this->generateReference('JU'),
            'description' => $desc,
            'source_model' => 'Angsuran',
            'source_id' => $angsuran->id,
            'anggota_id' => $pinjaman->anggota_id,
        ]);

        // Debit Kas
        $journal->details()->create([
            'accounting_account_id' => $kasId,
            'debit' => $angsuran->jumlah_bayar,
            'credit' => 0
        ]);
        
        // Kredit Piutang (Pokok)
        if ($angsuran->pokok_angsuran > 0) {
            $journal->details()->create([
                'accounting_account_id' => $piutangId,
                'debit' => 0,
                'credit' => $angsuran->pokok_angsuran
            ]);
        }

        // Kredit Pendapatan (Bunga/Jasa)
        if ($angsuran->bunga_jasa > 0) {
            $journal->details()->create([
                'accounting_account_id' => $pendapatanId,
                'debit' => 0,
                'credit' => $angsuran->bunga_jasa
            ]);
        }
    }

    public function deleteJournal($sourceModel, $sourceId)
    {
        $journals = AccountingJournal::withoutGlobalScope('exclude_admin_operator')
                                     ->where('source_model', $sourceModel)
                                     ->where('source_id', $sourceId)
                                     ->get();
        foreach ($journals as $journal) {
            $journal->details()->withoutGlobalScope('exclude_admin_operator')->delete();
            $journal->delete();
        }
    }

    public function recordDanaTransitManual($danaTransit)
    {
        if ($danaTransit->exclude_mode === 'all' || $danaTransit->exclude_mode === 'journal' || $danaTransit->exclude_calculation) {
            return; // Skip journal entry for transactions excluded from calculation
        }

        $opposingAccountId = $danaTransit->accounting_account_id;
        if (!$opposingAccountId) return;

        $kasId = $this->getAccountId('1.1.1');
        $contraAllocationId = $this->getAccountId(\App\Models\DanaTransit::CONTRA_ALLOCATION_ACCOUNT['code']);

        // Jika ini adalah Pencatatan Alokasi Dana Khusus di Dalam Kas (Saldo Awal Dana / Alokasi SHU Desember)
        // Uang fisiknya sudah berada di dalam Kas Utama, sehingga TIDAK mendebit 1.1.1 Kas Utama (agar Kas tidak ganda),
        // melainkan mendebit akun 3.1.5 Alokasi Pembagian SHU dan mengkredit Akun Pos Dana Khusus (misal 2.2.4 Dana Pendidikan).
        if (method_exists($danaTransit, 'isNonCashAllocation') && $danaTransit->isNonCashAllocation()) {
            \App\Models\DanaTransit::ensureSpecialFundAccounts();
            $contraAllocationId = $contraAllocationId ?: $this->getAccountId(\App\Models\DanaTransit::CONTRA_ALLOCATION_ACCOUNT['code']);
            if (!$contraAllocationId || $opposingAccountId == $contraAllocationId || ($kasId && $opposingAccountId == $kasId)) {
                return;
            }

            $labelSumber = $danaTransit->sumber === 'alokasi_awal' ? 'Alokasi Saldo Awal Dana' : 'Alokasi SHU Dana Khusus';
            $desc = $labelSumber . " (Di Dalam Kas) - " . $danaTransit->keterangan;

            $journal = AccountingJournal::create([
                'transaction_date' => $danaTransit->waktu_transaksi,
                'reference_code' => $this->generateReference('JU'),
                'description' => $desc,
                'source_model' => 'DanaTransit',
                'source_id' => $danaTransit->id,
                'anggota_id' => null,
            ]);

            if ($danaTransit->jenis == 'masuk') {
                // Debit Alokasi Pembagian SHU (3.1.5), Kredit Pos Dana Khusus (misal 2.1.5 Dana Pendidikan)
                $journal->details()->create([
                    'accounting_account_id' => $contraAllocationId,
                    'debit' => $danaTransit->jumlah,
                    'credit' => 0
                ]);
                $journal->details()->create([
                    'accounting_account_id' => $opposingAccountId,
                    'debit' => 0,
                    'credit' => $danaTransit->jumlah
                ]);
            } else {
                // Koreksi pengurangan alokasi non-kas
                $journal->details()->create([
                    'accounting_account_id' => $opposingAccountId,
                    'debit' => $danaTransit->jumlah,
                    'credit' => 0
                ]);
                $journal->details()->create([
                    'accounting_account_id' => $contraAllocationId,
                    'debit' => 0,
                    'credit' => $danaTransit->jumlah
                ]);
            }
            return;
        }

        if (!$kasId || $opposingAccountId == $kasId || ($contraAllocationId && $opposingAccountId == $contraAllocationId)) {
            return; // Cegah jurnal kontra-diri (misal Debit 1.1.1 vs Kredit 1.1.1 yang menghasilkan efek 0 di Neraca)
        }

        $prefixDesc = $danaTransit->sumber === 'penggunaan_dana'
            ? "Penggunaan Dana Khusus - "
            : "Dana Transit (" . ucfirst($danaTransit->jenis) . ") - ";
        $desc = $prefixDesc . $danaTransit->keterangan;

        $journal = AccountingJournal::create([
            'transaction_date' => $danaTransit->waktu_transaksi,
            'reference_code' => $this->generateReference('JU'),
            'description' => $desc,
            'source_model' => 'DanaTransit',
            'source_id' => $danaTransit->id,
            'anggota_id' => null,
        ]);

        if ($danaTransit->jenis == 'masuk') {
            // Debit Kas, Kredit Opposing Account (e.g. Pendapatan / Pos Dana)
            $journal->details()->create([
                'accounting_account_id' => $kasId,
                'debit' => $danaTransit->jumlah,
                'credit' => 0
            ]);
            $journal->details()->create([
                'accounting_account_id' => $opposingAccountId,
                'debit' => 0,
                'credit' => $danaTransit->jumlah
            ]);
        } else {
            // Debit Opposing Account (e.g. Beban / Pos Dana Pendidikan saat digunakan), Kredit Kas
            $journal->details()->create([
                'accounting_account_id' => $opposingAccountId,
                'debit' => $danaTransit->jumlah,
                'credit' => 0
            ]);
            $journal->details()->create([
                'accounting_account_id' => $kasId,
                'debit' => 0,
                'credit' => $danaTransit->jumlah
            ]);
        }
    }

    /**
     * Sinkronisasi jurnal untuk baris DanaTransit (baik transaksi manual maupun terhubung ke Simpanan/Pinjaman/Angsuran).
     */
    public function syncFromTransit(\App\Models\DanaTransit $transaksi): void
    {
        if (in_array($transaksi->sumber, ['manual', 'alokasi_awal', 'alokasi_shu', 'penggunaan_dana'], true)) {
            $this->deleteJournal('DanaTransit', $transaksi->id);
            if ($transaksi->exclude_mode !== 'all' && $transaksi->exclude_mode !== 'journal' && !$transaksi->exclude_calculation) {
                $this->recordDanaTransitManual($transaksi);
            }
            return;
        }

        $modelMap = [
            'pinjaman' => 'Pinjaman',
            'angsuran' => 'Angsuran',
            'simpanan' => 'Simpanan',
        ];
        if (isset($modelMap[$transaksi->sumber]) && $transaksi->referensi_id) {
            $this->syncSourceRecord($modelMap[$transaksi->sumber], (int) $transaksi->referensi_id, $transaksi);
        }
    }

    /**
     * Hapus lalu buat ulang jurnal untuk transaksi sumber (Pinjaman / Angsuran / Simpanan) dengan menghormati status exclude DanaTransit.
     */
    public function syncSourceRecord(string $modelType, int $modelId, ?\App\Models\DanaTransit $transit = null): void
    {
        $this->deleteJournal($modelType, $modelId);

        $sumberKey = strtolower($modelType);
        $transit = $transit ?? \App\Models\DanaTransit::where('sumber', $sumberKey)
            ->where('referensi_id', $modelId)
            ->first();

        if ($transit && ($transit->exclude_calculation || in_array($transit->exclude_mode, ['all', 'journal'], true))) {
            return;
        }

        if ($modelType === 'Pinjaman') {
            $pinjaman = \App\Models\Pinjaman::find($modelId);
            if ($pinjaman) {
                if ($pinjaman->isTopup()) {
                    $this->recordPinjamanTopup($pinjaman, $pinjaman->dana_cair, $pinjaman->sisa_pokok_lama);
                } else {
                    $this->recordPinjaman($pinjaman);
                }
            }
        } elseif ($modelType === 'Angsuran') {
            $angsuran = \App\Models\Angsuran::find($modelId);
            if ($angsuran) {
                $this->recordAngsuran($angsuran);
            }
        } elseif ($modelType === 'Simpanan') {
            $simpanan = \App\Models\Simpanan::find($modelId);
            if ($simpanan) {
                $this->recordSimpanan($simpanan);
            }
        }
    }
}
