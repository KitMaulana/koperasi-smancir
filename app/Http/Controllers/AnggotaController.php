<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Imports\AnggotaImport;
use App\Exports\AnggotaExport;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Facades\Excel;

class AnggotaController extends Controller
{
    public function index()
    {
        $perPage = request('per_page', 10);
        $statusFilter = request('status_filter', 'aktif'); // default aktif
        $search = request('search');
        
        $query = Anggota::query();
        if ($statusFilter == 'aktif') {
            $query->whereRaw("LOWER(status) = 'aktif'");
        } elseif ($statusFilter == 'nonaktif') {
            $query->whereRaw("LOWER(status) != 'aktif'");
        }

        if ($search) {
            $query->where('nama_anggota', 'like', '%' . $search . '%');
        }

        $anggotas = $query->paginate($perPage)->withQueryString();
        $totalAktif = Anggota::whereRaw("LOWER(status) = 'aktif'")->count();
        $totalNonaktif = Anggota::whereRaw("LOWER(status) != 'aktif'")->count();

        return view('anggota.index', compact('anggotas', 'perPage', 'statusFilter', 'totalAktif', 'totalNonaktif'));
    }
    public function create()
    {
        return view('anggota.create');
    }

    public function store(Request $request)
    {
        $request->validate([
            'kode_anggota' => 'required|string|unique:anggotas,kode_anggota',
            'nama_anggota' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan,L,P',
            'jenis_anggota' => 'required|in:guru,siswa',
            'kelas' => 'nullable|string|max:100',
            'alamat' => 'nullable|string',
            'no_hp' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255|unique:anggotas,email|unique:users,email',
            'password' => 'nullable|string|min:6',
            'status' => 'required|string'
        ], [
            'email.unique' => 'Email ini sudah terdaftar di sistem. Gunakan email lain.',
        ]);

        $anggota = new Anggota($request->except('password'));
        $anggota->customPassword = $request->password;
        $anggota->save();

        return redirect()->route('anggota.index')->with('success', 'Data Anggota berhasil ditambahkan!');
    }

    public function edit(Anggota $anggotum)
    {
        return view('anggota.edit', compact('anggotum'));
    }

    public function update(Request $request, Anggota $anggotum)
    {
        $request->validate([
            'kode_anggota' => 'required|string|unique:anggotas,kode_anggota,' . $anggotum->id,
            'nama_anggota' => 'required|string|max:255',
            'jenis_kelamin' => 'required|in:Laki-laki,Perempuan,L,P',
            'jenis_anggota' => 'required|in:guru,siswa',
            'kelas' => 'nullable|string|max:100',
            'alamat' => 'nullable|string',
            'no_hp' => 'nullable|string|max:20',
            'email' => 'nullable|email|max:255|unique:anggotas,email,' . $anggotum->id . '|unique:users,email,' . ($anggotum->user->id ?? 'NULL'),
            'password' => 'nullable|string|min:6',
            'status' => 'required|string'
        ], [
            'email.unique' => 'Email ini sudah terdaftar di sistem. Gunakan email lain.',
        ]);

        if ($request->filled('password')) {
            $anggotum->customPassword = $request->password;
        }
        $anggotum->update($request->except('password'));

        return redirect()->route('anggota.index')->with('success', 'Anggota berhasil diperbarui.');
    }

    public function destroy(Anggota $anggotum)
    {
        $anggotum->delete();
        return redirect()->route('anggota.index')->with('success', 'Data anggota berhasil dihapus.');
    }

    public function toggleStatus(Anggota $anggota)
    {
        if (strtolower($anggota->status) == 'aktif') {
            $anggota->update(['status' => 'nonaktif']);
            $msg = 'Anggota dinonaktifkan dan masuk ke daftar Mantan Anggota.';
        } else {
            $anggota->update(['status' => 'aktif']);
            $msg = 'Anggota kembali diaktifkan menjadi Anggota Aktif.';
        }
        return back()->with('success', $msg);
    }

    public function bulkDestroy(Request $request)
    {
        $ids = $request->ids;
        if (!$ids || !is_array($ids)) {
            return redirect()->route('anggota.index')->with('error', 'Tidak ada data anggota yang dipilih untuk dihapus.');
        }

        // Model events will handle User cleanup automatically
        Anggota::whereIn('id', $ids)->get()->each(function ($anggota) {
            $anggota->delete();
        });

        return redirect()->route('anggota.index')->with('success', count($ids) . ' data anggota berhasil dihapus sekaligus.');
    }

    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv|max:2048'
        ]);

        try {
            $import = new AnggotaImport;
            Excel::import($import, $request->file('file'));

            $message = 'Data Anggota berhasil diimpor!';
            if (!empty($import->skipped)) {
                $skippedMsg = implode(' | ', $import->skipped);
                return redirect()->route('anggota.index')
                    ->with('success', $message)
                    ->with('warning', 'Beberapa data dilewati: ' . $skippedMsg);
            }

            return redirect()->route('anggota.index')->with('success', $message);
        } catch (\Exception $e) {
            return redirect()->route('anggota.index')->with('error', 'Terjadi kesalahan saat mengimpor data: ' . $e->getMessage());
        }
    }

    public function template()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_anggota.csv"',
        ];

        $columns = ['kode_anggota', 'nama_anggota', 'jenis_kelamin', 'jenis_anggota', 'alamat', 'no_hp', 'email', 'password', 'status'];

        $callback = function() use($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            
            // Contoh data dengan password (kosong = default budiutama123)
            fputcsv($file, ['ANG-001', 'Budi Santoso', 'L', 'guru', 'Jl. Pendidikan No 1', '081234567890', 'budi@example.com', 'budiutama123', 'aktif']);

            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    public function exportExcel()
    {
        $statusFilter = request('status_filter', 'aktif');
        $search = request('search');
        
        $filename = 'daftar_anggota_' . ($statusFilter == 'nonaktif' ? 'mantan_' : 'aktif_') . date('Ymd_His') . '.xlsx';
        
        return Excel::download(new AnggotaExport($statusFilter, $search), $filename);
    }
}
