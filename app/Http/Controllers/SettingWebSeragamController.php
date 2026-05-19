<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SettingPenjualanSeragam;

class SettingWebSeragamController extends Controller
{
    /**
     * Tampilkan halaman Pengaturan Web Seragam
     */
    public function index()
    {
        // Ambil setting aktif (tahun pelajaran aktif)
        $setting = SettingPenjualanSeragam::where('is_active', true)
            ->orderBy('created_at', 'desc')
            ->first();

        // Ambil semua tahun pelajaran untuk referensi
        $allSettings = SettingPenjualanSeragam::orderBy('created_at', 'desc')->get();

        return view('setting-web-seragam.index', compact('setting', 'allSettings'));
    }

    /**
     * Simpan pengaturan web seragam
     */
    public function update(Request $request)
    {
        $request->validate([
            'setting_id' => 'required|exists:setting_penjualan_seragams,id',
            'tahun_pelajaran' => 'required|string|max:20',
            'harga_paket' => 'required|numeric|min:0',
            'deskripsi_publik' => 'nullable|string',
            'no_wa_admin' => 'nullable|string|max:20',
            'pesan_wa_default' => 'nullable|string|max:500',
            'is_portal_aktif' => 'nullable',
        ]);

        $setting = SettingPenjualanSeragam::findOrFail($request->setting_id);

        $setting->update([
            'tahun_pelajaran' => $request->tahun_pelajaran,
            'harga_paket' => $request->harga_paket,
            'deskripsi_publik' => $request->deskripsi_publik,
            'no_wa_admin' => $request->no_wa_admin,
            'pesan_wa_default' => $request->pesan_wa_default,
            'is_portal_aktif' => $request->has('is_portal_aktif'),
        ]);

        return redirect()->route('setting-web-seragam.index')
            ->with('success', 'Pengaturan Web Seragam berhasil disimpan!');
    }
}
