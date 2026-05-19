<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\DataPenting;
use Illuminate\Support\Facades\Auth;

class DataPentingController extends Controller
{
    /**
     * Admin view to manage Data Penting.
     */
    public function index()
    {
        $dataPentings = DataPenting::orderBy('created_at', 'desc')->paginate(15);
        return view('data-penting.index', compact('dataPentings'));
    }

    /**
     * Store new data.
     */
    public function store(Request $request)
    {
        $request->validate([
            'nama_file' => 'required|string|max:255',
            'link_drive' => 'required|url',
        ]);

        DataPenting::create([
            'nama_file' => $request->nama_file,
            'link_drive' => $request->link_drive,
            'is_guru' => $request->has('is_guru'),
            'is_siswa' => $request->has('is_siswa'),
        ]);

        return back()->with('success', 'Dokumen penting berhasil ditambahkan!');
    }

    /**
     * Delete data.
     */
    public function destroy(DataPenting $dataPenting)
    {
        $dataPenting->delete();
        return back()->with('success', 'Dokumen berhasil dihapus.');
    }

    /**
     * View for Guru/Siswa.
     */
    public function memberIndex()
    {
        $user = Auth::user();
        $query = DataPenting::query();

        if ($user->role == 'guru') {
            $query->where('is_guru', true);
        } elseif ($user->role == 'siswa') {
            $query->where('is_siswa', true);
        } else {
            // Admin can see everything in their management view, 
            // but if they access this, show all just in case.
            $query->where(function($q) {
                $q->where('is_guru', true)->orWhere('is_siswa', true);
            });
        }

        $documents = $query->orderBy('nama_file', 'asc')->get();

        return view('data-penting.member', compact('documents'));
    }
}
