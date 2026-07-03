<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SettingPenjualanSeragam;
use App\Models\PenjualanSeragam;
use App\Models\PembayaranSeragam;
use App\Imports\SeragamImport;
use App\Exports\SeragamExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class PenjualanSeragamController extends Controller
{
    /**
     * Landing page: show list of tahun pelajaran
     */
    public function index()
    {
        $settings = SettingPenjualanSeragam::orderBy('created_at', 'desc')->get();

        // Compute summary stats for each tahun
        foreach ($settings as $setting) {
            $setting->total_siswa = $setting->penjualans()->count();
            $setting->total_dana_masuk = PembayaranSeragam::whereIn(
                'penjualan_seragam_id',
                $setting->penjualans()->pluck('id')
            )->sum('jumlah_bayar');

            // Count lunas
            $lunasCount = 0;
            $totalHutang = 0;
            foreach ($setting->penjualans as $p) {
                $target = $p->getTargetTagihan();
                $bayar = $p->totalTerbayar();
                if ($target > 0 && $bayar >= $target) {
                    $lunasCount++;
                }
                if ($target > 0) {
                    $sisa = $target - $bayar;
                    if ($sisa > 0)
                        $totalHutang += $sisa;
                }
            }
            $setting->total_lunas = $lunasCount;
            $setting->total_hutang = $totalHutang;
        }

        return view('seragam.index', compact('settings'));
    }

    /**
     * Store new setting tahun pelajaran
     */
    public function storeSetting(Request $request)
    {
        $request->validate([
            'tahun_pelajaran' => 'required|string|max:20',
            'jenis_seragam_text' => 'required|string',
            'harga_paket' => 'required|numeric|min:0',
        ]);

        // Parse comma-separated jenis seragam
        $jenisList = array_filter(array_map('trim', explode(',', $request->jenis_seragam_text)));

        if (empty($jenisList)) {
            return back()->with('error', 'Jenis seragam tidak boleh kosong.');
        }

        SettingPenjualanSeragam::create([
            'tahun_pelajaran' => $request->tahun_pelajaran,
            'jenis_seragam' => $jenisList,
            'harga_paket' => $request->harga_paket,
            'deskripsi_publik' => $request->deskripsi_publik,
            'is_active' => true,
        ]);

        return back()->with('success', 'Tahun pelajaran baru berhasil ditambahkan!');
    }

    /**
     * Update setting tahun pelajaran
     */
    public function updateSetting(Request $request, $id)
    {
        $setting = SettingPenjualanSeragam::findOrFail($id);

        $request->validate([
            'tahun_pelajaran' => 'required|string|max:20',
            'jenis_seragam_text' => 'required|string',
            'harga_paket' => 'required|numeric|min:0',
        ]);

        $jenisList = array_filter(array_map('trim', explode(',', $request->jenis_seragam_text)));

        $setting->update([
            'tahun_pelajaran' => $request->tahun_pelajaran,
            'jenis_seragam' => $jenisList,
            'harga_paket' => $request->harga_paket,
            'deskripsi_publik' => $request->deskripsi_publik,
        ]);

        return back()->with('success', 'Setting tahun pelajaran berhasil diperbarui!');
    }

    /**
     * Delete setting (cascade to all students of that year)
     */
    public function destroySetting($id)
    {
        $setting = SettingPenjualanSeragam::findOrFail($id);
        $setting->delete();
        return redirect()->route('seragam.index')->with('success', 'Tahun pelajaran berhasil dihapus beserta datanya.');
    }

    /**
     * Show detail page: tabel siswa + seragam dinamis for a specific tahun
     */
    public function detail(Request $request, $settingId)
    {
        $setting = SettingPenjualanSeragam::findOrFail($settingId);
        $jenisList = $setting->getJenisSeragamList();

        $perPage = $request->input('per_page', 50);
        $search = $request->input('search');
        $filterKelas = $request->input('filter_kelas');
        $filterStatus = $request->input('filter_status');

        $query = PenjualanSeragam::where('setting_id', $settingId)
            ->with(['pembayarans' => function($q) { $q->where('status', 'verified'); }])
            ->withSum(['pembayarans' => function($q) { $q->where('status', 'verified'); }], 'jumlah_bayar');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_siswa', 'like', "%{$search}%")
                    ->orWhere('asal_smp', 'like', "%{$search}%");
            });
        }

        if ($filterKelas) {
            if ($filterKelas === 'belum_ada') {
                $query->where(function ($q) {
                    $q->whereNull('kelas')->orWhere('kelas', '');
                });
            } else {
                $query->where('kelas', $filterKelas);
            }
        }

        if ($filterStatus) {
            $hargaPaket = $setting->harga_paket;
            if ($filterStatus === 'lunas') {
                $query->where(function ($q) use ($hargaPaket) {
                    $q->where(function ($sq) use ($hargaPaket) {
                        $sq->where('beli_paket', 1)
                            ->whereRaw("(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_seragams WHERE penjualan_seragam_id = penjualan_seragams.id AND status = 'verified') >= ?", [$hargaPaket]);
                    })->orWhere(function ($sq) {
                        $sq->where('beli_paket', 0)
                            ->whereRaw("(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_seragams WHERE penjualan_seragam_id = penjualan_seragams.id AND status = 'verified') >= total_tagihan_manual")
                            ->where('total_tagihan_manual', '>', 0);
                    });
                });
            } elseif ($filterStatus === 'hutang') {
                $query->where(function ($q) use ($hargaPaket) {
                    $q->where(function ($sq) use ($hargaPaket) {
                        $sq->where('beli_paket', 1)
                            ->whereRaw("(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_seragams WHERE penjualan_seragam_id = penjualan_seragams.id AND status = 'verified') < ?", [$hargaPaket]);
                    })->orWhere(function ($sq) {
                        $sq->where('beli_paket', 0)
                            ->where(function ($ssq) {
                                $ssq->whereRaw("(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_seragams WHERE penjualan_seragam_id = penjualan_seragams.id AND status = 'verified') < total_tagihan_manual")
                                    ->orWhere('total_tagihan_manual', '<=', 0);
                            });
                    });
                });
            }
        }

        $filterJalur = $request->input('filter_jalur');
        $sortBy = $request->input('sort_by', 'nama_siswa');
        $sortOrder = $request->input('sort_order', 'asc');

        if ($filterJalur) {
            if ($filterJalur === 'belum_ada') {
                $query->where(function ($q) {
                    $q->whereNull('jalur_masuk')->orWhere('jalur_masuk', '');
                });
            } else {
                $query->where('jalur_masuk', $filterJalur);
            }
        }

        $allowedSortFields = ['nama_siswa', 'jalur_masuk', 'kelas'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'nama_siswa';
        }
        if (!in_array($sortOrder, ['asc', 'desc'])) {
            $sortOrder = 'asc';
        }

        if ($sortBy === 'jalur_masuk') {
            $query->orderBy('jalur_masuk', $sortOrder)->orderBy('nama_siswa', 'asc');
        } elseif ($sortBy === 'kelas') {
            $query->orderBy('kelas', $sortOrder)->orderBy('nama_siswa', 'asc');
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        $seragams = $query->paginate($perPage)->appends($request->query());

        $kelasList = PenjualanSeragam::where('setting_id', $settingId)
            ->whereNotNull('kelas')->where('kelas', '!=', '')
            ->distinct()->orderBy('kelas', 'asc')->pluck('kelas');

        $jalurList = PenjualanSeragam::where('setting_id', $settingId)
            ->whereNotNull('jalur_masuk')->where('jalur_masuk', '!=', '')
            ->distinct()->orderBy('jalur_masuk', 'asc')->pluck('jalur_masuk');

        $totalSiswa = PenjualanSeragam::where('setting_id', $settingId)->count();

        // Rekapitulasi
        $allPenjualanIds = PenjualanSeragam::where('setting_id', $settingId)->pluck('id');
        $totalDanaMasuk = PembayaranSeragam::whereIn('penjualan_seragam_id', $allPenjualanIds)->where('status', 'verified')->sum('jumlah_bayar');

        // Compute total tagihan & hutang
        $allPenjualans = PenjualanSeragam::where('setting_id', $settingId)->with('pembayarans')->get();
        $totalTagihan = 0;
        $totalHutang = 0;
        $totalLunas = 0;
        $totalBelumLunas = 0;

        foreach ($allPenjualans as $p) {
            $target = $p->getTargetTagihan();
            $bayar = $p->totalTerbayar();
            if ($target > 0) {
                $totalTagihan += $target;
                $sisa = max(0, $target - $bayar);
                $totalHutang += $sisa;
                if ($bayar >= $target) {
                    $totalLunas++;
                } else {
                    $totalBelumLunas++;
                }
            }
        }

        $listJalur = $setting->getListJalur();

        return view('seragam.detail', compact(
            'setting',
            'jenisList',
            'seragams',
            'perPage',
            'search',
            'filterKelas',
            'filterStatus',
            'filterJalur',
            'sortBy',
            'sortOrder',
            'kelasList',
            'jalurList',
            'totalSiswa',
            'totalDanaMasuk',
            'totalTagihan',
            'totalHutang',
            'totalLunas',
            'totalBelumLunas',
            'listJalur'
        ));
    }

    /**
     * Update pathway (jalur/jurusan) options for this setting.
     */
    public function updateJalur(Request $request, $settingId)
    {
        $setting = SettingPenjualanSeragam::findOrFail($settingId);
        $request->validate([
            'action' => 'required|in:add,delete',
            'jalur' => 'required|string|max:100',
        ]);

        $currentJalur = $setting->getListJalur();
        $targetJalur = trim($request->jalur);

        if ($request->action === 'add') {
            if ($targetJalur === '') {
                return back()->with('error', 'Nama jalur tidak boleh kosong.');
            }
            if (!in_array($targetJalur, $currentJalur)) {
                $currentJalur[] = $targetJalur;
            }
        } elseif ($request->action === 'delete') {
            $currentJalur = array_values(array_filter($currentJalur, function($item) use ($targetJalur) {
                return $item !== $targetJalur;
            }));
        }

        $setting->update([
            'list_jalur' => $currentJalur
        ]);

        return back()->with('success', 'Pengaturan pilihan jalur berhasil diperbarui.');
    }

    /**
     * Store new student to a tahun
     */
    public function store(Request $request)
    {
        $request->validate([
            'setting_id' => 'required|exists:setting_penjualan_seragams,id',
            'nama_siswa' => 'required|string|max:255',
            'nisn' => 'nullable|string|max:20',
            'asal_smp' => 'nullable|string|max:255',
            'jalur_masuk' => 'nullable|string|max:100',
        ]);

        // Build empty detail_seragam from setting
        $setting = SettingPenjualanSeragam::findOrFail($request->setting_id);
        $details = [];
        foreach ($setting->getJenisSeragamList() as $jenis) {
            $details[$jenis] = ['ukuran' => '', 'status' => false];
        }

        PenjualanSeragam::create([
            'setting_id' => $request->setting_id,
            'nama_siswa' => $request->nama_siswa,
            'nisn' => $request->nisn,
            'asal_smp' => $request->asal_smp,
            'jalur_masuk' => $request->jalur_masuk,
            'detail_seragam' => $details,
            'beli_paket' => false, // Default belum pesan paket
        ]);

        return back()->with('success', 'Siswa berhasil ditambahkan.');
    }

    /**
     * Import students from Excel
     */
    public function import(Request $request)
    {
        $request->validate([
            'file' => 'required|mimes:xlsx,xls,csv',
            'setting_id' => 'required|exists:setting_penjualan_seragams,id',
        ]);

        Excel::import(new SeragamImport($request->setting_id), $request->file('file'));

        return back()->with('success', 'Data siswa berhasil diimpor!');
    }

    /**
     * Inline update (AJAX)
     */
    public function updateInline(Request $request)
    {
        $item = PenjualanSeragam::findOrFail($request->id);

        $field = $request->field;
        $value = $request->value;

        // Standard fields
        $allowedFields = ['kelas', 'jenis_kelamin', 'beli_paket', 'total_tagihan_manual', 'nisn', 'nama_siswa', 'asal_smp', 'jalur_masuk'];

        if (in_array($field, $allowedFields)) {
            if ($field === 'beli_paket') {
                $value = ($value === '1' || $value === 1 || $value === 'true' || $value === true) ? 1 : 0;
            }
            if ($field === 'total_tagihan_manual') {
                $value = floatval(str_replace(['.', ','], ['', '.'], $value));
            }
            $item->$field = $value;
            $item->save();

            $item->load('pembayarans');
            return response()->json([
                'success' => true,
                'id' => $item->id,
                'is_lunas' => $item->isLunas(),
                'sisa_hutang' => $item->getSisaHutang(),
                'target' => $item->getTargetTagihan(),
                'beli_paket' => $item->beli_paket,
                'total_terbayar' => $item->totalTerbayar(),
            ]);
        }

        // Detail seragam fields (ukuran_xxx or status_xxx format)
        if (str_starts_with($field, 'ukuran__') || str_starts_with($field, 'status__')) {
            $parts = explode('__', $field, 2);
            $action = $parts[0]; // 'ukuran' or 'status'
            $jenisName = $parts[1]; // the seragam type name

            $details = $item->detail_seragam ?? [];
            if (!isset($details[$jenisName])) {
                $details[$jenisName] = ['ukuran' => '', 'status' => false];
            }

            if ($action === 'ukuran') {
                $details[$jenisName]['ukuran'] = strtoupper($value);
            } elseif ($action === 'status') {
                $details[$jenisName]['status'] = ($value === '1' || $value === 1 || $value === 'true' || $value === true);
            }

            $item->detail_seragam = $details;
            $item->save();

            return response()->json([
                'success' => true,
                'id' => $item->id,
                'is_lunas' => $item->isLunas(),
                'sisa_hutang' => $item->getSisaHutang(),
                'target' => $item->getTargetTagihan(),
                'beli_paket' => $item->beli_paket,
                'total_terbayar' => $item->totalTerbayar(),
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Field tidak valid'], 400);
    }

    /**
     * Store pembayaran with manual date
     */
    public function storePembayaran(Request $request)
    {
        $request->validate([
            'penjualan_seragam_id' => 'required|exists:penjualan_seragams,id',
            'jumlah_bayar' => 'required|numeric|min:1',
            'tanggal_bayar' => 'required|date',
            'keterangan' => 'nullable|string'
        ]);

        PembayaranSeragam::create([
            'penjualan_seragam_id' => $request->penjualan_seragam_id,
            'jumlah_bayar' => $request->jumlah_bayar,
            'tanggal_bayar' => $request->tanggal_bayar,
            'waktu_bayar' => now(),
            'keterangan' => $request->keterangan
        ]);

        return back()->with('success', 'Pembayaran seragam berhasil ditambahkan!');
    }

    /**
     * Update pembayaran yang sudah ada
     */
    public function updatePembayaran(Request $request, $id)
    {
        $pembayaran = PembayaranSeragam::findOrFail($id);
        
        $request->validate([
            'jumlah_bayar' => 'required|numeric|min:1',
            'tanggal_bayar' => 'required|date',
            'keterangan' => 'nullable|string'
        ]);

        $pembayaran->update([
            'jumlah_bayar' => $request->jumlah_bayar,
            'tanggal_bayar' => $request->tanggal_bayar,
            'keterangan' => $request->keterangan
        ]);

        return response()->json(['success' => true, 'message' => 'Pembayaran berhasil diperbarui']);
    }

    /**
     * Hapus pembayaran
     */
    public function destroyPembayaran($id)
    {
        $pembayaran = PembayaranSeragam::findOrFail($id);
        $pembayaran->delete();
        return response()->json(['success' => true, 'message' => 'Pembayaran berhasil dihapus']);
    }

    /**
     * Get histori pembayaran via AJAX
     */
    public function getHistoriPembayaran($id)
    {
        $pembayarans = PembayaranSeragam::where('penjualan_seragam_id', $id)
            ->orderBy('tanggal_bayar', 'asc')
            ->orderBy('waktu_bayar', 'asc')
            ->get();

        $pembayarans->transform(function ($p) {
            $p->tanggal_format = $p->tanggal_bayar->format('d/m/Y');
            $p->waktu_format = $p->waktu_bayar->format('d/m/Y H:i');
            $p->jumlah_format = 'Rp ' . number_format($p->jumlah_bayar, 0, ',', '.');
            $p->status_badge = $p->status === 'verified' 
                ? '<span class="badge bg-success">Verified</span>' 
                : ($p->status === 'pending' ? '<span class="badge bg-warning text-dark">Pending</span>' : '<span class="badge bg-danger">Rejected</span>');
            return $p;
        });

        // Also return student financial info
        $penjualan = PenjualanSeragam::with('setting', 'pembayarans')->find($id);
        $meta = [
            'target' => $penjualan ? $penjualan->getTargetTagihan() : 0,
            'total_bayar' => $penjualan ? $penjualan->totalTerbayar() : 0,
            'sisa_hutang' => $penjualan ? $penjualan->getSisaHutang() : 0,
            'is_lunas' => $penjualan ? $penjualan->isLunas() : false,
            'beli_paket' => $penjualan ? $penjualan->beli_paket : false,
        ];

        return response()->json(['pembayarans' => $pembayarans, 'meta' => $meta]);
    }

    /**
     * Delete student
     */
    public function destroy($id)
    {
        $siswa = PenjualanSeragam::findOrFail($id);
        $settingId = $siswa->setting_id;
        $siswa->delete();
        return redirect()->route('seragam.detail', $settingId)->with('success', 'Data siswa berhasil dihapus.');
    }



    /**
     * Tampilkan halaman konfirmasi pembayaran pending
     */
    public function konfirmasiIndex()
    {
        $pendingPayments = PembayaranSeragam::with('penjualan.setting')
            ->where('status', 'pending')
            ->orderBy('created_at', 'desc')
            ->get();

        return view('seragam.konfirmasi', compact('pendingPayments'));
    }

    /**
     * Verifikasi pembayaran pending
     */
    public function verifikasiPembayaran(Request $request, $id)
    {
        $pembayaran = PembayaranSeragam::findOrFail($id);
        $pembayaran->update(['status' => 'verified']);

        if ($request->filled('jadwal_pengukuran')) {
            $pembayaran->penjualan->update([
                'jadwal_pengukuran' => $request->jadwal_pengukuran
            ]);
        }

        return back()->with('success', 'Pembayaran berhasil diverifikasi.');
    }

    /**
     * Tolak pembayaran pending
     */
    public function tolakPembayaran(Request $request, $id)
    {
        $pembayaran = PembayaranSeragam::findOrFail($id);
        
        $request->validate([
            'alasan' => 'required|string|max:255'
        ]);

        $pembayaran->update([
            'status' => 'rejected',
            'keterangan' => $request->alasan
        ]);

        return back()->with('success', 'Pembayaran ditolak dengan alasan: ' . $request->alasan);
    }

    /**
     * Export Excel per tahun pelajaran
     */
    public function exportExcel($settingId)
    {
        $setting = SettingPenjualanSeragam::findOrFail($settingId);
        $filename = 'Seragam_' . str_replace('/', '-', $setting->tahun_pelajaran) . '.xlsx';

        return Excel::download(new SeragamExport($settingId), $filename);
    }

    /**
     * Download CSV Template for Import
     */
    public function template()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_seragam.csv"',
        ];

        $columns = ['NO', 'NISN', 'NAMA SISWA', 'ASAL SMP', 'JALUR MASUK'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            fputcsv($file, $columns);
            fputcsv($file, ['1', '1234567890', 'Budi Santoso', 'SMPN 1 Ciruas', 'Zonasi']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }

    /**
     * Export PDF of students (F4 Landscape)
     */
    public function exportPdf(Request $request, $settingId)
    {
        $setting = SettingPenjualanSeragam::findOrFail($settingId);
        $jenisList = $setting->getJenisSeragamList();

        $search = $request->input('search');
        $filterKelas = $request->input('filter_kelas');
        $filterStatus = $request->input('filter_status');
        $filterJalur = $request->input('filter_jalur');
        $sortBy = $request->input('sort_by', 'nama_siswa');
        $sortOrder = $request->input('sort_order', 'asc');

        $query = PenjualanSeragam::where('setting_id', $settingId)
            ->with(['pembayarans' => function($q) { $q->where('status', 'verified'); }])
            ->withSum(['pembayarans' => function($q) { $q->where('status', 'verified'); }], 'jumlah_bayar');

        if ($search) {
            $query->where(function ($q) use ($search) {
                $q->where('nama_siswa', 'like', "%{$search}%")
                    ->orWhere('asal_smp', 'like', "%{$search}%");
            });
        }

        if ($filterKelas) {
            if ($filterKelas === 'belum_ada') {
                $query->where(function ($q) {
                    $q->whereNull('kelas')->orWhere('kelas', '');
                });
            } else {
                $query->where('kelas', $filterKelas);
            }
        }

        if ($filterStatus) {
            $hargaPaket = $setting->harga_paket;
            if ($filterStatus === 'lunas') {
                $query->where(function ($q) use ($hargaPaket) {
                    $q->where(function ($sq) use ($hargaPaket) {
                        $sq->where('beli_paket', 1)
                            ->whereRaw("(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_seragams WHERE penjualan_seragam_id = penjualan_seragams.id AND status = 'verified') >= ?", [$hargaPaket]);
                    })->orWhere(function ($sq) {
                        $sq->where('beli_paket', 0)
                            ->whereRaw("(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_seragams WHERE penjualan_seragam_id = penjualan_seragams.id AND status = 'verified') >= total_tagihan_manual")
                            ->where('total_tagihan_manual', '>', 0);
                    });
                });
            } elseif ($filterStatus === 'hutang') {
                $query->where(function ($q) use ($hargaPaket) {
                    $q->where(function ($sq) use ($hargaPaket) {
                        $sq->where('beli_paket', 1)
                            ->whereRaw("(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_seragams WHERE penjualan_seragam_id = penjualan_seragams.id AND status = 'verified') < ?", [$hargaPaket]);
                    })->orWhere(function ($sq) {
                        $sq->where('beli_paket', 0)
                            ->where(function ($ssq) {
                                $ssq->whereRaw("(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_seragams WHERE penjualan_seragam_id = penjualan_seragams.id AND status = 'verified') < total_tagihan_manual")
                                    ->orWhere('total_tagihan_manual', '<=', 0);
                            });
                    });
                });
            }
        }

        if ($filterJalur) {
            if ($filterJalur === 'belum_ada') {
                $query->where(function ($q) {
                    $q->whereNull('jalur_masuk')->orWhere('jalur_masuk', '');
                });
            } else {
                $query->where('jalur_masuk', $filterJalur);
            }
        }

        $allowedSortFields = ['nama_siswa', 'jalur_masuk', 'kelas'];
        if (!in_array($sortBy, $allowedSortFields)) {
            $sortBy = 'nama_siswa';
        }
        if (!in_array($sortOrder, ['asc', 'desc'])) {
            $sortOrder = 'asc';
        }

        if ($sortBy === 'jalur_masuk') {
            $query->orderBy('jalur_masuk', $sortOrder)->orderBy('nama_siswa', 'asc');
        } elseif ($sortBy === 'kelas') {
            $query->orderBy('kelas', $sortOrder)->orderBy('nama_siswa', 'asc');
        } else {
            $query->orderBy($sortBy, $sortOrder);
        }

        $seragams = $query->get();

        $title = 'DAFTAR SISWA PENJUALAN SERAGAM';
        $subtitle = 'Tahun Pelajaran: ' . $setting->tahun_pelajaran;

        $pdf = Pdf::loadView('pdf.seragam-students', compact('setting', 'jenisList', 'seragams', 'title', 'subtitle'));
        
        // F4 Landscape: 13 inches wide, 8.5 inches high
        return $pdf->setPaper([0, 0, 612, 936], 'landscape')->download('Siswa_Seragam_' . str_replace('/', '-', $setting->tahun_pelajaran) . '.pdf');
    }

    /**
     * Export PDF Rekapitulasi Keuangan (F4 Portrait)
     */
    public function rekapKeuanganPdf(Request $request, $settingId)
    {
        $setting = SettingPenjualanSeragam::findOrFail($settingId);
        $period = $request->input('period', 'today');

        $query = PembayaranSeragam::where('status', 'verified')
            ->whereHas('penjualan', function($q) use ($settingId) {
                $q->where('setting_id', $settingId);
            });

        $startDate = null;
        $endDate = null;
        $periodLabel = '';

        $today = \Carbon\Carbon::today();
        if ($period === 'today') {
            $startDate = $today;
            $endDate = $today;
            $periodLabel = 'Hari Ini (' . $today->format('d/m/Y') . ')';
        } elseif ($period === 'this_week') {
            $startDate = $today->copy()->startOfWeek();
            $endDate = $today->copy()->endOfWeek();
            $periodLabel = 'Minggu Ini (' . $startDate->format('d/m/Y') . ' - ' . $endDate->format('d/m/Y') . ')';
        } elseif ($period === 'this_month') {
            $startDate = $today->copy()->startOfMonth();
            $endDate = $today->copy()->endOfMonth();
            $periodLabel = 'Bulan Ini (' . $startDate->translatedFormat('F Y') . ')';
        } elseif ($period === 'this_year') {
            $startDate = $today->copy()->startOfYear();
            $endDate = $today->copy()->endOfYear();
            $periodLabel = 'Tahun Ini (' . $startDate->format('Y') . ')';
        } elseif ($period === 'custom') {
            $startDate = \Carbon\Carbon::parse($request->input('start_date'));
            $endDate = \Carbon\Carbon::parse($request->input('end_date'));
            $periodLabel = 'Kustom (' . $startDate->format('d/m/Y') . ' - ' . $endDate->format('d/m/Y') . ')';
        }

        if ($startDate && $endDate) {
            $query->whereBetween('tanggal_bayar', [$startDate->format('Y-m-d'), $endDate->format('Y-m-d')]);
        }

        $pembayarans = $query->with('penjualan')->orderBy('tanggal_bayar', 'asc')->get();

        $title = 'LAPORAN REKAPITULASI KEUANGAN SERAGAM';
        $subtitle = 'Tahun Pelajaran: ' . $setting->tahun_pelajaran . ' | Periode: ' . $periodLabel;

        $pdf = Pdf::loadView('pdf.seragam-rekap-keuangan', compact('setting', 'pembayarans', 'title', 'subtitle', 'periodLabel'));

        // F4 Portrait: 8.5 inches wide, 13 inches high
        return $pdf->setPaper([0, 0, 612, 936], 'portrait')->download('Rekap_Keuangan_Seragam_' . str_replace('/', '-', $setting->tahun_pelajaran) . '_' . $period . '.pdf');
    }
}
