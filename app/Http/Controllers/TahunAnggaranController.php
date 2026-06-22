<?php

namespace App\Http\Controllers;

use App\Models\TahunAnggaran;
use Illuminate\Http\Request;

class TahunAnggaranController extends Controller
{
    public function store(Request $request)
    {
        $request->validate([
            'tahun' => 'required|string|max:20',
            'jenis' => 'required|in:seragam,modul',
        ]);

        $exists = TahunAnggaran::where('tahun', $request->tahun)
            ->where('jenis', $request->jenis)
            ->exists();

        if ($exists) {
            return back()->withErrors(['tahun' => 'Tahun Anggaran ini sudah ada.']);
        }

        TahunAnggaran::create([
            'tahun' => $request->tahun,
            'jenis' => $request->jenis,
            'is_closed' => false,
        ]);

        return back()->with('success', 'Tahun Anggaran berhasil ditambahkan!');
    }

    public function close(Request $request)
    {
        $request->validate([
            'tahun' => 'required|string|max:20',
            'jenis' => 'required|in:seragam,modul',
        ]);

        $tahunAnggaran = TahunAnggaran::where('tahun', $request->tahun)
            ->where('jenis', $request->jenis)
            ->firstOrFail();

        $tahunAnggaran->update([
            'is_closed' => true,
            'closed_at' => now(),
        ]);

        return back()->with('success', 'Buku Kas Tahun Anggaran ' . $request->tahun . ' berhasil ditutup!');
    }
}
