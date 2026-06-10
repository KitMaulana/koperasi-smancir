<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DanaTransit;

class DanaTransitController extends Controller
{
    public function index(Request $request)
    {
        $perPage = $request->input('per_page', 10);
        $filter = $request->input('filter', 'semua');
        $statusHitung = $request->input('status_hitung', 'semua');
        $search = $request->input('search');
        $periode = $request->input('periode', 'semua');
        $startDate = $request->input('start_date');
        $endDate = $request->input('end_date');

        // Resolve dates based on selected quick period
        if ($periode === 'hari_ini') {
            $startDate = now()->startOfDay()->toDateTimeString();
            $endDate = now()->endOfDay()->toDateTimeString();
        } elseif ($periode === 'minggu_ini') {
            $startDate = now()->startOfWeek()->toDateTimeString();
            $endDate = now()->endOfWeek()->toDateTimeString();
        } elseif ($periode === 'bulan_ini') {
            $startDate = now()->startOfMonth()->toDateTimeString();
            $endDate = now()->endOfDay()->toDateTimeString(); // If filtering this month, we search up to today/now
            // Wait, to cover the whole month properly:
            $endDate = now()->endOfMonth()->toDateTimeString();
        } elseif ($periode === 'tahun_ini') {
            $startDate = now()->startOfYear()->toDateTimeString();
            $endDate = now()->endOfYear()->toDateTimeString();
        } elseif ($periode === 'custom') {
            if ($startDate) {
                $startDate = \Carbon\Carbon::parse($startDate)->startOfDay()->toDateTimeString();
            }
            if ($endDate) {
                $endDate = \Carbon\Carbon::parse($endDate)->endOfDay()->toDateTimeString();
            }
        } else {
            // For 'semua' or invalid period, ignore quick date bounds unless custom is set
            $startDate = null;
            $endDate = null;
        }

        $query = DanaTransit::with('account');

        if ($filter && $filter !== 'semua') {
            $query->where('jenis', $filter);
        }

        if ($statusHitung === 'dihitung' || $statusHitung === 'none') {
            $query->where('exclude_mode', 'none');
        } elseif ($statusHitung === 'diabaikan' || $statusHitung === 'all') {
            $query->where('exclude_mode', 'all');
        } elseif ($statusHitung === 'dashboard') {
            $query->where('exclude_mode', 'dashboard');
        } elseif ($statusHitung === 'journal') {
            $query->where('exclude_mode', 'journal');
        }

        if ($search) {
            $query->where('keterangan', 'like', '%' . $search . '%');
        }

        if ($startDate) {
            $query->where('waktu_transaksi', '>=', $startDate);
        }
        if ($endDate) {
            $query->where('waktu_transaksi', '<=', $endDate);
        }

        $transaksis = $query->orderBy('waktu_transaksi', 'desc')
            ->paginate($perPage)
            ->appends($request->query());

        // Totals query matches same search, status, and date filters, but NOT the 'jenis' filter.
        $totalsQuery = DanaTransit::query();

        if ($statusHitung === 'dihitung' || $statusHitung === 'none') {
            $totalsQuery->where('exclude_mode', 'none');
        } elseif ($statusHitung === 'diabaikan' || $statusHitung === 'all') {
            $totalsQuery->where('exclude_mode', 'all');
        } elseif ($statusHitung === 'dashboard') {
            $totalsQuery->where('exclude_mode', 'dashboard');
        } elseif ($statusHitung === 'journal') {
            $totalsQuery->where('exclude_mode', 'journal');
        }

        if ($search) {
            $totalsQuery->where('keterangan', 'like', '%' . $search . '%');
        }

        if ($startDate) {
            $totalsQuery->where('waktu_transaksi', '>=', $startDate);
        }
        if ($endDate) {
            $totalsQuery->where('waktu_transaksi', '<=', $endDate);
        }

        $totalMasuk = (clone $totalsQuery)
            ->where('jenis', 'masuk')
            ->where('exclude_mode', '!=', 'all')
            ->where('exclude_calculation', false)
            ->sum('jumlah');

        $totalKeluar = (clone $totalsQuery)
            ->where('jenis', 'keluar')
            ->where('exclude_mode', '!=', 'all')
            ->where('exclude_calculation', false)
            ->sum('jumlah');

        $saldoTransit = $totalMasuk - $totalKeluar;

        $accounts = \App\Models\AccountingAccount::orderBy('code', 'asc')->get();

        return view('dana-transit.index', compact('transaksis', 'perPage', 'filter', 'statusHitung', 'search', 'totalMasuk', 'totalKeluar', 'saldoTransit', 'accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:1',
            'keterangan' => 'required|string|max:500',
            'waktu_transaksi' => 'required|date',
            'accounting_account_id' => 'required|exists:accounting_accounts,id',
            'exclude_mode' => 'nullable|in:none,dashboard,all,journal',
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi)) {
            return back()->with('error', 'Transaksi gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $excludeMode = $request->input('exclude_mode', 'none');
        $excludeCalculation = ($excludeMode === 'all') ? true : false;

        $danaTransit = DanaTransit::create([
            'jenis' => $request->jenis,
            'jumlah' => $request->jumlah,
            'keterangan' => $request->keterangan,
            'sumber' => 'manual',
            'accounting_account_id' => $request->accounting_account_id,
            'waktu_transaksi' => $request->waktu_transaksi,
            'exclude_calculation' => $excludeCalculation,
            'exclude_mode' => $excludeMode,
        ]);

        $this->syncJournal($danaTransit);

        return back()->with('success', 'Transaksi dana transit berhasil disimpan dan dicatat di jurnal umum!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:0.01',
            'keterangan' => 'required|string|max:500',
            'waktu_transaksi' => 'required|date',
            'accounting_account_id' => 'required|exists:accounting_accounts,id',
            'exclude_mode' => 'nullable|in:none,dashboard,all,journal',
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi)) {
            return back()->with('error', 'Update gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $transaksi = DanaTransit::findOrFail($id);

        \DB::transaction(function () use ($transaksi, $request) {
            $excludeMode = $request->input('exclude_mode', 'none');
            $excludeCalculation = ($excludeMode === 'all') ? true : false;

            $transaksi->update([
                'jenis' => $request->jenis,
                'jumlah' => $request->jumlah,
                'keterangan' => $request->keterangan,
                'accounting_account_id' => $request->accounting_account_id,
                'waktu_transaksi' => $request->waktu_transaksi,
                'exclude_calculation' => $excludeCalculation,
                'exclude_mode' => $excludeMode,
            ]);

            $this->syncJournal($transaksi);
        });

        return back()->with('success', 'Transaksi dana transit berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $transaksi = DanaTransit::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($transaksi->waktu_transaksi)) {
            return back()->with('error', 'Hapus gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        \DB::transaction(function () use ($transaksi) {
            $accountingService = app(\App\Services\AccountingService::class);
            if ($transaksi->sumber === 'manual') {
                $accountingService->deleteJournal('DanaTransit', $transaksi->id);
            } elseif ($transaksi->sumber === 'pinjaman') {
                $accountingService->deleteJournal('Pinjaman', $transaksi->referensi_id);
            } elseif ($transaksi->sumber === 'angsuran') {
                $accountingService->deleteJournal('Angsuran', $transaksi->referensi_id);
            } elseif ($transaksi->sumber === 'simpanan') {
                $accountingService->deleteJournal('Simpanan', $transaksi->referensi_id);
            }
            $transaksi->delete();
        });

        return back()->with('success', 'Transaksi dana transit berhasil dihapus!');
    }

    public function toggleCalculation(Request $request, $id)
    {
        $transaksi = DanaTransit::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($transaksi->waktu_transaksi)) {
            return back()->with('error', 'Gagal mengubah status: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        \DB::transaction(function () use ($transaksi, $request) {
            if ($request->has('exclude_mode')) {
                $newExcludeMode = $request->input('exclude_mode');
                if (!in_array($newExcludeMode, ['none', 'dashboard', 'all', 'journal'])) {
                    $newExcludeMode = 'none';
                }
            } else {
                $isCurrentlyExcluded = ($transaksi->exclude_mode !== 'none');
                $newExcludeMode = $isCurrentlyExcluded ? 'none' : 'all';
            }
            
            $excludeCalculation = ($newExcludeMode === 'all') ? true : false;

            $transaksi->update([
                'exclude_calculation' => $excludeCalculation,
                'exclude_mode' => $newExcludeMode,
            ]);

            $this->syncJournal($transaksi);
        });

        return back()->with('success', "Status perhitungan transaksi berhasil diperbarui!");
    }

    public function bulkAction(Request $request)
    {
        $request->validate([
            'ids' => 'required|array',
            'ids.*' => 'exists:dana_transits,id',
            'bulk_action' => 'required|in:delete,exclude,include,none,dashboard,all,journal',
        ]);

        $ids = $request->ids;
        $action = $request->bulk_action;

        $closedPeriodsCount = 0;
        $validTransactions = [];

        foreach ($ids as $id) {
            $transaksi = DanaTransit::findOrFail($id);
            if (\App\Models\AccountingPeriod::isClosed($transaksi->waktu_transaksi)) {
                $closedPeriodsCount++;
            } else {
                $validTransactions[] = $transaksi;
            }
        }

        if (count($validTransactions) === 0) {
            return back()->with('error', "Gagal melakukan aksi massal: Semua transaksi yang dipilih berada pada periode akuntansi yang sudah ditutup.");
        }

        $accountingService = app(\App\Services\AccountingService::class);
        $successCount = 0;

        \DB::transaction(function () use ($validTransactions, $action, $accountingService, &$successCount) {
            foreach ($validTransactions as $transaksi) {
                if ($action === 'delete') {
                    if ($transaksi->sumber === 'manual') {
                        $accountingService->deleteJournal('DanaTransit', $transaksi->id);
                    } elseif ($transaksi->sumber === 'pinjaman') {
                        $accountingService->deleteJournal('Pinjaman', $transaksi->referensi_id);
                    } elseif ($transaksi->sumber === 'angsuran') {
                        $accountingService->deleteJournal('Angsuran', $transaksi->referensi_id);
                    } elseif ($transaksi->sumber === 'simpanan') {
                        $accountingService->deleteJournal('Simpanan', $transaksi->referensi_id);
                    }
                    $transaksi->delete();
                    $successCount++;
                } else {
                    $targetMode = null;
                    if ($action === 'none' || $action === 'include') {
                        $targetMode = 'none';
                    } elseif ($action === 'dashboard') {
                        $targetMode = 'dashboard';
                    } elseif ($action === 'journal') {
                        $targetMode = 'journal';
                    } elseif ($action === 'all' || $action === 'exclude') {
                        $targetMode = 'all';
                    }

                    if ($targetMode && $transaksi->exclude_mode !== $targetMode) {
                        $excludeCalculation = ($targetMode === 'all') ? true : false;
                        $transaksi->update([
                            'exclude_calculation' => $excludeCalculation,
                            'exclude_mode' => $targetMode
                        ]);
                        $this->syncJournal($transaksi);
                        $successCount++;
                    }
                }
            }
        });

        $actionText = '';
        if ($action === 'delete') {
            $actionText = 'dihapus';
        } elseif ($action === 'exclude' || $action === 'all') {
            $actionText = 'diabaikan dari dashboard & semua laporan keuangan';
        } elseif ($action === 'dashboard') {
            $actionText = 'diabaikan dari dashboard saja';
        } elseif ($action === 'journal') {
            $actionText = 'muncul di dashboard saja (tanpa jurnal)';
        } elseif ($action === 'include' || $action === 'none') {
            $actionText = 'dimasukkan kembali ke perhitungan saldo';
        }

        $message = "Berhasil memproses $successCount transaksi (aksi: $actionText).";
        if ($closedPeriodsCount > 0) {
            $message .= " ($closedPeriodsCount transaksi dilewati karena periode akuntansi ditutup.)";
        }

        return back()->with('success', $message);
    }

    private function syncJournal(DanaTransit $transaksi)
    {
        $accountingService = app(\App\Services\AccountingService::class);

        // 1. Delete existing journal entries based on transit source
        if ($transaksi->sumber === 'manual') {
            $accountingService->deleteJournal('DanaTransit', $transaksi->id);
        } elseif ($transaksi->sumber === 'pinjaman') {
            $accountingService->deleteJournal('Pinjaman', $transaksi->referensi_id);
        } elseif ($transaksi->sumber === 'angsuran') {
            $accountingService->deleteJournal('Angsuran', $transaksi->referensi_id);
        } elseif ($transaksi->sumber === 'simpanan') {
            $accountingService->deleteJournal('Simpanan', $transaksi->referensi_id);
        }

        // 2. Re-record journal if exclude_mode is 'none'
        if ($transaksi->exclude_mode !== 'all' && $transaksi->exclude_mode !== 'journal' && !$transaksi->exclude_calculation) {
            if ($transaksi->sumber === 'manual') {
                $accountingService->recordDanaTransitManual($transaksi);
            } elseif ($transaksi->sumber === 'pinjaman') {
                $pinjaman = \App\Models\Pinjaman::find($transaksi->referensi_id);
                if ($pinjaman) {
                    if ($pinjaman->isTopup()) {
                        $accountingService->recordPinjamanTopup($pinjaman, $pinjaman->dana_cair, $pinjaman->sisa_pokok_lama);
                    } else {
                        $accountingService->recordPinjaman($pinjaman);
                    }
                }
            } elseif ($transaksi->sumber === 'angsuran') {
                $angsuran = \App\Models\Angsuran::find($transaksi->referensi_id);
                if ($angsuran) {
                    $accountingService->recordAngsuran($angsuran);
                }
            } elseif ($transaksi->sumber === 'simpanan') {
                $simpanan = \App\Models\Simpanan::find($transaksi->referensi_id);
                if ($simpanan) {
                    $accountingService->recordSimpanan($simpanan);
                }
            }
        }
    }
}
