<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AccountingAccount;
use App\Models\AccountingJournalDetail;

class AccountingAccountController extends Controller
{
    public function index()
    {
        $accounts = AccountingAccount::orderBy('code', 'asc')->get();
        
        // Group by type
        $groupedAccounts = [
            'Aset Lancar' => $accounts->where('type', 'Aset Lancar'),
            'Aset Tetap' => $accounts->where('type', 'Aset Tetap'),
            'Kewajiban' => $accounts->where('type', 'Kewajiban'),
            'Ekuitas' => $accounts->where('type', 'Ekuitas'),
            'Pendapatan' => $accounts->where('type', 'Pendapatan'),
            'Beban' => $accounts->where('type', 'Beban'),
        ];

        return view('accounting.accounts.index', compact('groupedAccounts', 'accounts'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'code' => 'required|string|unique:accounting_accounts,code|max:20',
            'name' => 'required|string|max:100',
            'type' => 'required|in:Aset Lancar,Aset Tetap,Kewajiban,Ekuitas,Pendapatan,Beban',
            'normal_balance' => 'required|in:debit,kredit',
        ]);

        AccountingAccount::create([
            'code' => $request->code,
            'name' => $request->name,
            'type' => $request->type,
            'normal_balance' => $request->normal_balance,
        ]);

        return redirect()->route('accounting.accounts.index')->with('success', 'Akun baru berhasil ditambahkan.');
    }

    public function update(Request $request, $id)
    {
        $account = AccountingAccount::findOrFail($id);

        $request->validate([
            'code' => 'required|string|max:20|unique:accounting_accounts,code,' . $account->id,
            'name' => 'required|string|max:100',
            'type' => 'required|in:Aset Lancar,Aset Tetap,Kewajiban,Ekuitas,Pendapatan,Beban',
            'normal_balance' => 'required|in:debit,kredit',
        ]);

        $account->update([
            'code' => $request->code,
            'name' => $request->name,
            'type' => $request->type,
            'normal_balance' => $request->normal_balance,
        ]);

        return redirect()->route('accounting.accounts.index')->with('success', 'Informasi akun berhasil diperbarui.');
    }

    public function destroy($id)
    {
        $account = AccountingAccount::findOrFail($id);

        // Check if referenced in Journal Details
        $hasJournal = AccountingJournalDetail::where('accounting_account_id', $account->id)->exists();
        if ($hasJournal) {
            return redirect()->route('accounting.accounts.index')->with('error', 'Gagal menghapus: Akun ini sudah memiliki riwayat transaksi di Jurnal Umum.');
        }

        // Check if referenced in Dana Transit
        $hasTransit = \App\Models\DanaTransit::where('accounting_account_id', $account->id)->exists();
        if ($hasTransit) {
            return redirect()->route('accounting.accounts.index')->with('error', 'Gagal menghapus: Akun ini sedang digunakan pada pengaturan Dana Transit.');
        }

        $account->delete();

        return redirect()->route('accounting.accounts.index')->with('success', 'Akun berhasil dihapus dari sistem.');
    }
}
