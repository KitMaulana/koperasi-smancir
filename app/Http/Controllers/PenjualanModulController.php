<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\SettingModulPelajaran;
use App\Models\PenjualanModul;
use App\Models\PembayaranModul;
use App\Imports\ModulImport;
use App\Exports\ModulExport;
use Maatwebsite\Excel\Facades\Excel;
use Barryvdh\DomPDF\Facade\Pdf;

class PenjualanModulController extends Controller
{
    /**
     * Landing page: show list of tahun pelajaran
     */
    public function index()
    {
        $settings = SettingModulPelajaran::orderBy('created_at', 'desc')->get();

        foreach ($settings as $setting) {
            $setting->total_siswa = $setting->penjualans()->count();
            $setting->total_dana_masuk = PembayaranModul::whereIn(
                'penjualan_modul_id',
                $setting->penjualans()->pluck('id')
            )->sum('jumlah_bayar');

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
                    if ($sisa > 0) $totalHutang += $sisa;
                }
            }
            $setting->total_lunas = $lunasCount;
            $setting->total_hutang = $totalHutang;
        }

        return view('modul.index', compact('settings'));
    }

    /**
     * Store new setting tahun pelajaran
     */
    public function storeSetting(Request $request)
    {
        $request->validate([
            'tahun_pelajaran' => 'required|string|max:20',
            'jenis_modul_text' => 'required|string',
            'harga_paket' => 'required|numeric|min:0',
        ]);

        $jenisList = array_filter(array_map('trim', explode(',', $request->jenis_modul_text)));

        if (empty($jenisList)) {
            return back()->with('error', 'Jenis modul tidak boleh kosong.');
        }

        SettingModulPelajaran::create([
            'tahun_pelajaran' => $request->tahun_pelajaran,
            'jenis_modul' => $jenisList,
            'harga_paket' => $request->harga_paket,
            'is_active' => true,
        ]);

        return back()->with('success', 'Tahun pelajaran modul baru berhasil ditambahkan!');
    }

    /**
     * Update setting tahun pelajaran
     */
    public function updateSetting(Request $request, $id)
    {
        $setting = SettingModulPelajaran::findOrFail($id);

        $request->validate([
            'tahun_pelajaran' => 'required|string|max:20',
            'jenis_modul_text' => 'required|string',
            'harga_paket' => 'required|numeric|min:0',
        ]);

        $jenisList = array_filter(array_map('trim', explode(',', $request->jenis_modul_text)));

        $setting->update([
            'tahun_pelajaran' => $request->tahun_pelajaran,
            'jenis_modul' => $jenisList,
            'harga_paket' => $request->harga_paket,
        ]);

        return back()->with('success', 'Setting tahun pelajaran modul berhasil diperbarui!');
    }

    /**
     * Delete setting (cascade to all students of that year)
     */
    public function destroySetting($id)
    {
        $setting = SettingModulPelajaran::findOrFail($id);
        $setting->delete();
        return redirect()->route('modul.index')->with('success', 'Tahun pelajaran modul berhasil dihapus beserta datanya.');
    }

    /**
     * Show detail page
     */
    public function detail(Request $request, $settingId)
    {
        $setting = SettingModulPelajaran::findOrFail($settingId);
        $jenisList = $setting->getJenisModulList();

        $perPage = $request->input('per_page', 50);
        $search = $request->input('search');
        $filterKelas = $request->input('filter_kelas');
        $filterStatus = $request->input('filter_status');

        $query = PenjualanModul::where('setting_id', $settingId)
            ->with('pembayarans')
            ->withSum('pembayarans', 'jumlah_bayar');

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
                            ->whereRaw('(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_moduls WHERE penjualan_modul_id = penjualan_moduls.id) >= ?', [$hargaPaket]);
                    })->orWhere(function ($sq) {
                        $sq->where('beli_paket', 0)
                            ->whereRaw('(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_moduls WHERE penjualan_modul_id = penjualan_moduls.id) >= total_tagihan_manual')
                            ->where('total_tagihan_manual', '>', 0);
                    });
                });
            } elseif ($filterStatus === 'hutang') {
                $query->where(function ($q) use ($hargaPaket) {
                    $q->where(function ($sq) use ($hargaPaket) {
                        $sq->where('beli_paket', 1)
                            ->whereRaw('(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_moduls WHERE penjualan_modul_id = penjualan_moduls.id) < ?', [$hargaPaket]);
                    })->orWhere(function ($sq) {
                        $sq->where('beli_paket', 0)
                            ->where(function ($ssq) {
                                $ssq->whereRaw('(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_moduls WHERE penjualan_modul_id = penjualan_moduls.id) < total_tagihan_manual')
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

        $moduls = $query->paginate($perPage)->appends($request->query());

        $kelasList = PenjualanModul::where('setting_id', $settingId)
            ->whereNotNull('kelas')->where('kelas', '!=', '')
            ->distinct()->orderBy('kelas', 'asc')->pluck('kelas');

        $jalurList = PenjualanModul::where('setting_id', $settingId)
            ->whereNotNull('jalur_masuk')->where('jalur_masuk', '!=', '')
            ->distinct()->orderBy('jalur_masuk', 'asc')->pluck('jalur_masuk');

        $totalSiswa = PenjualanModul::where('setting_id', $settingId)->count();

        // Rekapitulasi
        $allPenjualanIds = PenjualanModul::where('setting_id', $settingId)->pluck('id');
        $totalDanaMasuk = PembayaranModul::whereIn('penjualan_modul_id', $allPenjualanIds)->sum('jumlah_bayar');

        $allPenjualans = PenjualanModul::where('setting_id', $settingId)->with('pembayarans')->get();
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

        return view('modul.detail', compact(
            'setting', 'jenisList', 'moduls', 'perPage', 'search', 'filterKelas', 'kelasList', 'filterStatus',
            'filterJalur', 'sortBy', 'sortOrder', 'jalurList', 'totalSiswa',
            'totalDanaMasuk', 'totalTagihan', 'totalHutang', 'totalLunas', 'totalBelumLunas'
        ));
    }

    /**
     * Store new student
     */
    public function store(Request $request)
    {
        $request->validate([
            'setting_id' => 'required|exists:setting_modul_pelajarans,id',
            'nama_siswa' => 'required|string|max:255',
            'nisn' => 'nullable|string|max:20',
            'asal_smp' => 'nullable|string|max:255',
            'jalur_masuk' => 'nullable|string|max:100',
        ]);

        $setting = SettingModulPelajaran::findOrFail($request->setting_id);
        $details = [];
        foreach ($setting->getJenisModulList() as $jenis) {
            $details[$jenis] = ['beli' => false];
        }

        PenjualanModul::create([
            'setting_id' => $request->setting_id,
            'nama_siswa' => $request->nama_siswa,
            'nisn' => $request->nisn,
            'asal_smp' => $request->asal_smp,
            'jalur_masuk' => $request->jalur_masuk,
            'detail_modul' => $details,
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
            'setting_id' => 'required|exists:setting_modul_pelajarans,id',
        ]);

        Excel::import(new ModulImport($request->setting_id), $request->file('file'));

        return back()->with('success', 'Data siswa berhasil diimpor!');
    }

    /**
     * Inline update (AJAX)
     */
    public function updateInline(Request $request)
    {
        $item = PenjualanModul::findOrFail($request->id);

        $field = $request->field;
        $value = $request->value;

        $allowedFields = ['kelas', 'jenis_kelamin', 'beli_paket', 'jumlah_modul_satuan', 'total_tagihan_manual', 'nisn', 'nama_siswa', 'asal_smp', 'jalur_masuk'];

        if (in_array($field, $allowedFields)) {
            if ($field === 'beli_paket') {
                $value = ($value === '1' || $value === 1 || $value === 'true' || $value === true) ? 1 : 0;
            }
            if ($field === 'total_tagihan_manual') {
                $value = floatval(str_replace(['.', ','], ['', '.'], $value));
            }
            if ($field === 'jumlah_modul_satuan') {
                $value = intval($value);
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
                'jumlah_modul' => $item->jumlah_modul_satuan,
                'beli_paket' => $item->beli_paket,
                'total_terbayar' => $item->totalTerbayar(),
            ]);
        }

        // Detail modul fields (beli__xxx format)
        if (str_starts_with($field, 'beli__')) {
            $parts = explode('__', $field, 2);
            $jenisName = $parts[1];

            $details = $item->detail_modul ?? [];
            if (!isset($details[$jenisName])) {
                $details[$jenisName] = ['beli' => false];
            }

            $details[$jenisName]['beli'] = ($value === '1' || $value === 1 || $value === 'true' || $value === true);

            $item->detail_modul = $details;
            
            // Recalculate count
            $count = 0;
            foreach ($details as $d) {
                if ($d['beli'] ?? false) $count++;
            }
            $item->jumlah_modul_satuan = $count;

            // Auto-switch to Paket if ALL modules are checked
            $totalModulsInSetting = count($item->setting->jenis_modul ?? []);
            if ($totalModulsInSetting > 0 && $count === $totalModulsInSetting) {
                $item->beli_paket = true;
            } else {
                $item->beli_paket = false;
            }

            $item->save();
            $item->refresh(); // Ensure we have updated calculated properties
            
            return response()->json([
                'success' => true,
                'id' => $item->id,
                'jumlah_modul' => $item->jumlah_modul_satuan,
                'beli_paket' => $item->beli_paket,
                'target' => $item->getTargetTagihan(),
                'sisa_hutang' => $item->getSisaHutang(),
                'is_lunas' => $item->isLunas(),
                'total_terbayar' => $item->totalTerbayar(),
            ]);
        }

        return response()->json(['success' => false, 'message' => 'Field tidak valid'], 400);
    }

    /**
     * Store pembayaran
     */
    public function storePembayaran(Request $request)
    {
        $request->validate([
            'penjualan_modul_id' => 'required|exists:penjualan_moduls,id',
            'jumlah_bayar' => 'required|numeric|min:1',
            'tanggal_bayar' => 'required|date',
            'keterangan' => 'nullable|string'
        ]);

        PembayaranModul::create([
            'penjualan_modul_id' => $request->penjualan_modul_id,
            'jumlah_bayar' => $request->jumlah_bayar,
            'tanggal_bayar' => $request->tanggal_bayar,
            'waktu_bayar' => now(),
            'keterangan' => $request->keterangan
        ]);

        return back()->with('success', 'Pembayaran modul berhasil ditambahkan!');
    }

    /**
     * Update pembayaran yang sudah ada
     */
    public function updatePembayaran(Request $request, $id)
    {
        $pembayaran = PembayaranModul::findOrFail($id);
        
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
        $pembayaran = PembayaranModul::findOrFail($id);
        $pembayaran->delete();
        return response()->json(['success' => true, 'message' => 'Pembayaran berhasil dihapus']);
    }

    /**
     * Get histori pembayaran via AJAX
     */
    public function getHistoriPembayaran($id)
    {
        $pembayarans = PembayaranModul::where('penjualan_modul_id', $id)
            ->orderBy('tanggal_bayar', 'asc')
            ->orderBy('waktu_bayar', 'asc')
            ->get();

        $pembayarans->transform(function ($p) {
            $p->tanggal_format = $p->tanggal_bayar->format('d/m/Y');
            $p->waktu_format = $p->waktu_bayar->format('d/m/Y H:i');
            $p->jumlah_format = 'Rp ' . number_format($p->jumlah_bayar, 0, ',', '.');
            return $p;
        });

        $penjualan = PenjualanModul::with('setting', 'pembayarans')->find($id);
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
        $siswa = PenjualanModul::findOrFail($id);
        $settingId = $siswa->setting_id;
        $siswa->delete();
        return redirect()->route('modul.detail', $settingId)->with('success', 'Data siswa berhasil dihapus.');
    }



    /**
     * Export Excel per tahun pelajaran
     */
    public function exportExcel($settingId)
    {
        $setting = SettingModulPelajaran::findOrFail($settingId);
        $filename = 'Modul_' . str_replace('/', '-', $setting->tahun_pelajaran) . '.xlsx';

        return Excel::download(new ModulExport($settingId), $filename);
    }

    /**
     * Download CSV Template for Import
     */
    public function template()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_modul.csv"',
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
        $setting = SettingModulPelajaran::findOrFail($settingId);
        $jenisList = $setting->getJenisModulList();

        $search = $request->input('search');
        $filterKelas = $request->input('filter_kelas');
        $filterStatus = $request->input('filter_status');
        $filterJalur = $request->input('filter_jalur');
        $sortBy = $request->input('sort_by', 'nama_siswa');
        $sortOrder = $request->input('sort_order', 'asc');

        $query = PenjualanModul::where('setting_id', $settingId)
            ->with(['pembayarans'])
            ->withSum(['pembayarans'], 'jumlah_bayar');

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
                            ->whereRaw('(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_moduls WHERE penjualan_modul_id = penjualan_moduls.id) >= ?', [$hargaPaket]);
                    })->orWhere(function ($sq) {
                        $sq->where('beli_paket', 0)
                            ->whereRaw('(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_moduls WHERE penjualan_modul_id = penjualan_moduls.id) >= total_tagihan_manual')
                            ->where('total_tagihan_manual', '>', 0);
                    });
                });
            } elseif ($filterStatus === 'hutang') {
                $query->where(function ($q) use ($hargaPaket) {
                    $q->where(function ($sq) use ($hargaPaket) {
                        $sq->where('beli_paket', 1)
                            ->whereRaw('(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_moduls WHERE penjualan_modul_id = penjualan_moduls.id) < ?', [$hargaPaket]);
                    })->orWhere(function ($sq) {
                        $sq->where('beli_paket', 0)
                            ->where(function ($ssq) {
                                $ssq->whereRaw('(SELECT COALESCE(SUM(jumlah_bayar), 0) FROM pembayaran_moduls WHERE penjualan_modul_id = penjualan_moduls.id) < total_tagihan_manual')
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

        $moduls = $query->get();

        $title = 'DAFTAR SISWA PENJUALAN MODUL';
        $subtitle = 'Tahun Pelajaran: ' . $setting->tahun_pelajaran;

        $pdf = Pdf::loadView('pdf.modul-students', compact('setting', 'jenisList', 'moduls', 'title', 'subtitle'));
        
        // F4 Landscape: 13 inches wide, 8.5 inches high
        return $pdf->setPaper([0, 0, 612, 936], 'landscape')->download('Siswa_Modul_' . str_replace('/', '-', $setting->tahun_pelajaran) . '.pdf');
    }

    /**
     * Export PDF Rekapitulasi Keuangan (F4 Portrait)
     */
    public function rekapKeuanganPdf(Request $request, $settingId)
    {
        $setting = SettingModulPelajaran::findOrFail($settingId);
        $period = $request->input('period', 'today');

        $query = PembayaranModul::whereHas('penjualan', function($q) use ($settingId) {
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

        $title = 'LAPORAN REKAPITULASI KEUANGAN MODUL';
        $subtitle = 'Tahun Pelajaran: ' . $setting->tahun_pelajaran . ' | Periode: ' . $periodLabel;

        $pdf = Pdf::loadView('pdf.modul-rekap-keuangan', compact('setting', 'pembayarans', 'title', 'subtitle', 'periodLabel'));

        // F4 Portrait: 8.5 inches wide, 13 inches high
        return $pdf->setPaper([0, 0, 612, 936], 'portrait')->download('Rekap_Keuangan_Modul_' . str_replace('/', '-', $setting->tahun_pelajaran) . '_' . $period . '.pdf');
    }
}
