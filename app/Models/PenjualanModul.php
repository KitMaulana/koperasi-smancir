<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PenjualanModul extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'penjualan_moduls';

    protected $fillable = [
        'setting_id', 'nama_siswa', 'nisn', 'asal_smp', 'jalur_masuk',
        'jenis_kelamin', 'kelas', 'detail_modul',
        'beli_paket', 'jumlah_modul_satuan', 'is_pesan_online', 'pemesanan_online_at', 'total_tagihan_manual', 'payment_token'
    ];

    protected $casts = [
        'detail_modul' => 'array',
        'beli_paket' => 'boolean',
        'jumlah_modul_satuan' => 'integer',
        'total_tagihan_manual' => 'decimal:2',
    ];

    public function setting()
    {
        return $this->belongsTo(SettingModulPelajaran::class, 'setting_id');
    }

    public function pembayarans()
    {
        return $this->hasMany(PembayaranModul::class, 'penjualan_modul_id');
    }

    public function totalTerbayar()
    {
        return $this->pembayarans()->sum('jumlah_bayar');
    }

    /**
     * Get target amount.
     * If beli_paket: use harga_paket from setting
     * If satuan: use total_tagihan_manual
     */
    public function getTargetTagihan()
    {
        if ($this->beli_paket) {
            return $this->setting ? $this->setting->harga_paket : 0;
        }
        return $this->total_tagihan_manual;
    }

    /**
     * Get sisa hutang
     */
    public function getSisaHutang()
    {
        $target = $this->getTargetTagihan();
        if ($target <= 0) return 0;
        $sisa = $target - $this->totalTerbayar();
        return max(0, $sisa);
    }

    /**
     * Check if lunas
     */
    public function isLunas()
    {
        $target = $this->getTargetTagihan();
        if ($target <= 0) return false;
        return $this->totalTerbayar() >= $target;
    }

    /**
     * Get detail for a specific modul type
     */
    public function getModulDetail($type)
    {
        $details = $this->detail_modul ?? [];
        return $details[$type] ?? ['beli' => false];
    }

    /**
     * Count how many modules this student is buying
     */
    public function countModulDibeli()
    {
        $details = $this->detail_modul ?? [];
        $count = 0;
        foreach ($details as $detail) {
            if ($detail['beli'] ?? false) $count++;
        }
        return $count;
    }

    /**
     * Generate unique payment token for online payment link
     */
    public function generatePaymentToken()
    {
        $this->payment_token = 'MDL-' . Str::random(24);
        $this->save();
        return $this->payment_token;
    }
}
