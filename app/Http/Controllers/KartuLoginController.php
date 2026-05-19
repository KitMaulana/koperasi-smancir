<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Anggota;
use App\Models\User;

class KartuLoginController extends Controller
{
    /**
     * Show list of guru members with print card options.
     */
    public function guru(Request $request)
    {
        $search = $request->input('search');
        $perPage = $request->input('per_page', 10);

        $query = Anggota::where('jenis_anggota', 'guru')->where('status', 'aktif');

        if ($search) {
            $query->where('nama_anggota', 'like', '%' . $search . '%');
        }

        $anggotas = $query->with('user')->orderBy('nama_anggota')->paginate($perPage)->appends($request->query());

        return view('kartu-login.guru', compact('anggotas', 'search', 'perPage'));
    }

    /**
     * Show list of siswa members with print card options.
     */
    public function siswa(Request $request)
    {
        $search = $request->input('search');
        $kelas = $request->input('kelas');
        $perPage = $request->input('per_page', 10);

        $query = Anggota::where('jenis_anggota', 'siswa')->where('status', 'aktif');

        if ($search) {
            $query->where('nama_anggota', 'like', '%' . $search . '%');
        }
        if ($kelas) {
            $query->where('kelas', $kelas);
        }

        $anggotas = $query->with('user')->orderBy('nama_anggota')->paginate($perPage)->appends($request->query());

        $kelasList = Anggota::where('jenis_anggota', 'siswa')
            ->where('status', 'aktif')
            ->whereNotNull('kelas')
            ->where('kelas', '!=', '')
            ->select('kelas')
            ->distinct()
            ->orderBy('kelas')
            ->pluck('kelas');

        return view('kartu-login.siswa', compact('anggotas', 'search', 'perPage', 'kelas', 'kelasList'));
    }

    /**
     * Print a single card for a member.
     */
    public function printSingle($id)
    {
        $anggota = Anggota::with('user')->findOrFail($id);
        $anggotas = collect([$anggota]);
        $jenis = $anggota->jenis_anggota;

        return view('kartu-login.print', compact('anggotas', 'jenis'));
    }

    /**
     * Print bulk cards based on selected IDs.
     */
    public function printBulk(Request $request)
    {
        $ids = $request->input('ids', []);
        $jenis = $request->input('jenis', 'guru');

        if (empty($ids)) {
            return back()->with('error', 'Tidak ada anggota yang dipilih untuk dicetak.');
        }

        $anggotas = Anggota::with('user')->whereIn('id', $ids)->orderBy('nama_anggota')->get();

        return view('kartu-login.print', compact('anggotas', 'jenis'));
    }

    /**
     * Print ALL active members of a type.
     */
    public function printAll(Request $request)
    {
        $jenis = $request->input('jenis', 'guru');
        $kelas = $request->input('kelas');

        $query = Anggota::with('user')
            ->where('jenis_anggota', $jenis)
            ->where('status', 'aktif');

        if ($kelas) {
            $query->where('kelas', $kelas);
        }

        $anggotas = $query->orderBy('nama_anggota')->get();

        return view('kartu-login.print', compact('anggotas', 'jenis'));
    }
}
