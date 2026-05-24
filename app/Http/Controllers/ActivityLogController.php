<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Spatie\Activitylog\Models\Activity;

class ActivityLogController extends Controller
{
    public function index(Request $request)
    {
        if (auth()->user()->role !== 'admin') {
            abort(403, 'Unauthorized action.');
        }

        // Automatically clean up logs older than 7 days to optimize database size
        Activity::where('created_at', '<', now()->subDays(7))->delete();

        $query = Activity::with('causer');

        // Filter by causer role
        if ($request->filled('role')) {
            $query->whereHasMorph('causer', [\App\Models\User::class], function ($q) use ($request) {
                $q->where('role', $request->role);
            });
        }

        // Filter by date
        if ($request->filled('start_date')) {
            $query->whereDate('created_at', '>=', $request->start_date);
        }
        if ($request->filled('end_date')) {
            $query->whereDate('created_at', '<=', $request->end_date);
        }

        // Sort by date
        $sort = $request->get('sort', 'desc');
        $query->orderBy('created_at', $sort);

        $logs = $query->paginate(20)->withQueryString();
        
        return view('activity_log.index', compact('logs'));
    }

    public static function getFieldName($key)
    {
        $dictionary = [
            'name' => 'Nama Pengguna',
            'email' => 'Email',
            'password' => 'Password',
            'role' => 'Role / Hak Akses',
            'anggota_id' => 'ID Anggota',
            'kode_anggota' => 'Kode Anggota',
            'nama_anggota' => 'Nama Anggota',
            'jenis_anggota' => 'Jenis Anggota',
            'jenis_kelamin' => 'Jenis Kelamin',
            'alamat' => 'Alamat',
            'no_hp' => 'No. HP',
            'status' => 'Status',
            'kelas' => 'Kelas',
            'jumlah' => 'Jumlah / Nominal',
            'jenis_simpanan' => 'Jenis Simpanan',
            'jenis_transaksi' => 'Jenis Transaksi',
            'keterangan' => 'Keterangan',
            'jumlah_pinjam' => 'Jumlah Pinjam',
            'tenor' => 'Tenor (Bulan)',
            'bunga' => 'Bunga (%)',
            'status_pinjaman' => 'Status Pinjaman',
            'debit' => 'Debit',
            'kredit' => 'Kredit',
            'nominal' => 'Nominal',
            'tahun_pelajaran' => 'Tahun Pelajaran',
            'deskripsi_publik' => 'Deskripsi Publik',
            'rencana_bayar' => 'Rencana Bayar',
            'jadwal_pengukuran' => 'Jadwal Pengukuran',
            'nama_seragam' => 'Nama Seragam',
            'harga' => 'Harga',
            'stok' => 'Stok',
            'ukuran' => 'Ukuran',
            'qty' => 'Jumlah Beli',
            'total' => 'Total',
            'bayar' => 'Bayar',
            'kembali' => 'Kembali',
            'catatan' => 'Catatan',
            'bukti_transfer' => 'Bukti Transfer',
            'status_pembayaran' => 'Status Pembayaran',
        ];

        return $dictionary[$key] ?? ucwords(str_replace('_', ' ', $key));
    }

    public static function formatLogDetails($log)
    {
        $description = $log->description;
        $properties = $log->properties;
        $details = [];

        if ($description === 'created') {
            $attributes = $properties['attributes'] ?? [];
            foreach ($attributes as $key => $value) {
                if (in_array($key, ['created_at', 'updated_at', 'id', 'password_hidden'])) continue;
                if ($key === 'password') {
                    $value = '********';
                }
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                $label = self::getFieldName($key);
                $details[] = "Mengisi <strong>{$label}</strong> dengan: <span class='text-success'>\"" . ($value ?? 'Kosong') . "\"</span>";
            }
        } elseif ($description === 'updated') {
            $attributes = $properties['attributes'] ?? [];
            $old = $properties['old'] ?? [];
            foreach ($attributes as $key => $value) {
                if (in_array($key, ['updated_at', 'password_hidden'])) continue;
                $oldValue = $old[$key] ?? 'Kosong';
                if ($key === 'password') {
                    $value = '********';
                    $oldValue = '********';
                }
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                if (is_array($oldValue)) {
                    $oldValue = json_encode($oldValue);
                }
                if ($oldValue === $value) continue;
                
                $label = self::getFieldName($key);
                $details[] = "Mengubah <strong>{$label}</strong> dari <span class='text-danger'>\"{$oldValue}\"</span> menjadi <span class='text-success'>\"{$value}\"</span>";
            }
        } elseif ($description === 'deleted') {
            $attributes = $properties['attributes'] ?? $properties;
            foreach ($attributes as $key => $value) {
                if (in_array($key, ['created_at', 'updated_at', 'id', 'password_hidden'])) continue;
                if ($key === 'password') {
                    $value = '********';
                }
                if (is_array($value)) {
                    $value = json_encode($value);
                }
                $label = self::getFieldName($key);
                $details[] = "<strong>{$label}</strong>: <span class='text-danger'>\"" . ($value ?? 'Kosong') . "\" (Dihapus)</span>";
            }
        } else {
            $details[] = json_encode($properties, JSON_PRETTY_PRINT);
        }

        return $details;
    }
}
