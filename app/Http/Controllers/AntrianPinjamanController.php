<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\AntrianPinjaman;
use App\Models\Anggota;

class AntrianPinjamanController extends Controller
{
    public function index(Request $request)
    {
        $search = $request->input('search');
        $filter = $request->input('filter', 'menunggu');
        $perPage = $request->input('per_page', 10);

        $query = AntrianPinjaman::with('anggota');

        if ($search) {
            $query->whereHas('anggota', function ($q) use ($search) {
                $q->where('nama_anggota', 'like', '%' . $search . '%');
            });
        }

        if ($filter && $filter !== 'semua') {
            $query->where('status', $filter);
        }

        $antrians = $query->orderBy('created_at', 'asc')
            ->paginate($perPage)
            ->appends($request->query());

        // Ambil daftar guru untuk dropdown pengajuan
        $guruList = Anggota::where('jenis_anggota', 'guru')
            ->where('status', 'aktif')
            ->orderBy('nama_anggota')
            ->get();

        return view('pinjaman.antrian', compact('antrians', 'search', 'filter', 'perPage', 'guruList'));
    }

    public function store(Request $request)
    {
        $request->validate([
            'anggota_id' => 'required|exists:anggotas,id',
            'nominal' => 'required|numeric|min:1',
            'keterangan' => 'nullable|string|max:500',
        ]);

        // Lock: prevent double submissions for the same member within 3 seconds
        $lockKey = 'lock_antrian_' . $request->anggota_id;
        if (!\Illuminate\Support\Facades\Cache::add($lockKey, true, 3)) {
            return back()->with('error', 'Gagal: Transaksi sedang diproses. Mohon tunggu 3 detik untuk menginput data baru pada nama yang sama.');
        }

        AntrianPinjaman::create([
            'anggota_id' => $request->anggota_id,
            'nominal' => $request->nominal,
            'keterangan' => $request->keterangan,
            'tanggal_pengajuan' => now(),
        ]);

        return back()->with('success', 'Pengajuan pinjaman berhasil ditambahkan ke antrian!');
    }

    public function approve($id)
    {
        $antrian = AntrianPinjaman::findOrFail($id);
        $antrian->update([
            'status' => 'tersalurkan',
            'tanggal_tersalurkan' => now(),
        ]);

        return back()->with('success', 'Pinjaman berhasil ditandai sebagai tersalurkan!');
    }

    public function destroy($id)
    {
        $antrian = AntrianPinjaman::findOrFail($id);
        $antrian->delete();

        return back()->with('success', 'Antrian pinjaman berhasil dihapus!');
    }
}
