<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Anggota;
use App\Models\Simpanan;
use App\Exports\ReportExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class SimpananSiswaController extends Controller
{
    public function index(Request $request)
    {
        $kelas = $request->input('kelas');
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);
        $query = Anggota::where('jenis_anggota', 'siswa')->where('status', 'aktif');

        if ($kelas) {
            $query->where('kelas', $kelas);
        }

        if ($search) {
            $query->where('nama_anggota', 'like', '%' . $search . '%');
        }

        $siswas = $query->with([
            'simpanans' => function ($q) {
                $q->orderBy('waktu_transaksi', 'asc');
            }
        ])->paginate($perPage)->appends($request->query());

        foreach ($siswas as $siswa) {
            $siswa->total_tabungan = $siswa->simpanans->where('jenis_transaksi', 'masuk')->sum('jumlah')
                - $siswa->simpanans->where('jenis_transaksi', 'keluar')->sum('jumlah');
        }

        $kelasList = Anggota::where('jenis_anggota', 'siswa')->where('status', 'aktif')
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->select('kelas')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');

        return view('simpanan-siswa.index', compact('siswas', 'kelasList', 'kelas', 'search', 'perPage'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'anggota_id' => 'required|exists:anggotas,id',
            'jenis_transaksi' => 'required|in:masuk,keluar',
            'jumlah' => 'required|numeric|min:1',
            'waktu_transaksi' => 'required|date'
        ]);

        if (\App\Models\Anggota::isAdminOperatorId($request->anggota_id)) {
            return back()->with('error', 'Transaksi ditolak: Akun Admin / Operator hanya berfungsi sebagai operator penginput data dan tidak dihitung sebagai anggota maupun akuntansi koperasi.');
        }

        // Lock: prevent double submissions for the same student within 3 seconds
        $lockKey = 'lock_simpanan_siswa_' . $request->anggota_id;
        if (!\Illuminate\Support\Facades\Cache::add($lockKey, true, 3)) {
            return back()->with('error', 'Gagal: Transaksi sedang diproses. Mohon tunggu 3 detik untuk menginput data baru pada nama yang sama.');
        }

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi)) {
            return back()->with('error', 'Transaksi gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        Simpanan::create([
            'anggota_id' => $request->anggota_id,
            'jenis_simpanan' => 'tabungan',
            'jenis_transaksi' => $request->jenis_transaksi,
            'jumlah' => $request->jumlah,
            'waktu_transaksi' => $request->waktu_transaksi,
        ]);

        return back()->with('success', 'Tabungan berhasil disimpan!');
    }

    public function update(Request $request, $id)
    {
        $request->validate([
            'jumlah' => 'required|numeric|min:1',
            'waktu_transaksi' => 'required|date'
        ]);

        $simpanan = Simpanan::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($request->waktu_transaksi) || \App\Models\AccountingPeriod::isClosed($simpanan->waktu_transaksi)) {
            return back()->with('error', 'Update gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $simpanan->update([
            'jumlah' => $request->jumlah,
            'waktu_transaksi' => $request->waktu_transaksi,
        ]);

        return back()->with('success', 'Tabungan berhasil diperbarui!');
    }

    public function destroy($id)
    {
        $simpanan = Simpanan::findOrFail($id);

        if (\App\Models\AccountingPeriod::isClosed($simpanan->waktu_transaksi)) {
            return back()->with('error', 'Hapus gagal: Periode akuntansi tersebut sudah ditutup (Closed).');
        }

        $simpanan->delete();

        return back()->with('success', 'Tabungan berhasil dihapus!');
    }

    public function pdf($id, Request $request)
    {
        $anggota = Anggota::findOrFail($id);
        $histori = Simpanan::where('anggota_id', $id)
                    ->orderBy('waktu_transaksi', 'asc') // Fixed: Ascending
                    ->get();
        
        $totalMasuk = $histori->where('jenis_transaksi', 'masuk')->sum('jumlah');
        $totalKeluar = $histori->where('jenis_transaksi', 'keluar')->sum('jumlah');
        $saldo = $totalMasuk - $totalKeluar;

        $title = 'Histori Tabungan Siswa';
        $data = [
            'anggota' => $anggota,
            'histori' => $histori,
            'saldo' => $saldo,
            'title' => $title
        ];

        if ($request->get('format') == 'excel') {
            return Excel::download(new ReportExport('pdf.simpanan-history', $data, $title), 'histori-tabungan-' . $anggota->nama_anggota . '.xlsx');
        }

        return Pdf::loadView('pdf.simpanan-history', $data)->download('histori-tabungan-' . $anggota->nama_anggota . '.pdf');
    }
}
