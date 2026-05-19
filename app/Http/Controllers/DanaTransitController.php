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
        $search = $request->input('search');

        $query = DanaTransit::with('account');

        if ($filter && $filter !== 'semua') {
            $query->where('jenis', $filter);
        }

        if ($search) {
            $query->where('keterangan', 'like', '%' . $search . '%');
        }

        $transaksis = $query->orderBy('waktu_transaksi', 'desc')
            ->paginate($perPage)
            ->appends($request->query());

        $totalMasuk = DanaTransit::where('jenis', 'masuk')->sum('jumlah');
        $totalKeluar = DanaTransit::where('jenis', 'keluar')->sum('jumlah');
        $saldoTransit = $totalMasuk - $totalKeluar;

        $accounts = \App\Models\AccountingAccount::orderBy('code', 'asc')->get();

        return view('dana-transit.index', compact('transaksis', 'perPage', 'filter', 'search', 'totalMasuk', 'totalKeluar', 'saldoTransit', 'accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'jenis' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:1',
            'keterangan' => 'required|string|max:500',
            'waktu_transaksi' => 'required|date',
            'accounting_account_id' => 'required|exists:accounting_accounts,id',
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi)) {
            return back()->with('error', 'Transaksi gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $danaTransit = DanaTransit::create([
            'jenis' => $request->jenis,
            'jumlah' => $request->jumlah,
            'keterangan' => $request->keterangan,
            'sumber' => 'manual',
            'accounting_account_id' => $request->accounting_account_id,
            'waktu_transaksi' => $request->waktu_transaksi,
        ]);

        $accountingService = app(\App\Services\AccountingService::class);
        $accountingService->recordDanaTransitManual($danaTransit);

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
        ]);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi)) {
            return back()->with('error', 'Update gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $transaksi = DanaTransit::findOrFail($id);

        \DB::transaction(function () use ($transaksi, $request) {
            $transaksi->update([
                'jenis' => $request->jenis,
                'jumlah' => $request->jumlah,
                'keterangan' => $request->keterangan,
                'accounting_account_id' => $request->accounting_account_id,
                'waktu_transaksi' => $request->waktu_transaksi,
            ]);

            $accountingService = app(\App\Services\AccountingService::class);
            $accountingService->deleteJournal('DanaTransit', $transaksi->id);
            $accountingService->recordDanaTransitManual($transaksi);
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
            $accountingService->deleteJournal('DanaTransit', $transaksi->id);
            $transaksi->delete();
        });

        return back()->with('success', 'Transaksi dana transit berhasil dihapus!');
    }
}
