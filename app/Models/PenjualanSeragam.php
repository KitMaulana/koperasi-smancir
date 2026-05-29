<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

class PenjualanSeragam extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'penjualan_seragams';

    protected $fillable = [
        'setting_id', 'nama_siswa', 'nisn', 'asal_smp', 'jalur_masuk',
        'jenis_kelamin', 'kelas', 'detail_seragam',
        'beli_paket', 'is_pesan_online', 'pemesanan_online_at', 'total_tagihan_manual', 'payment_token', 'rencana_bayar', 'jadwal_pengukuran',
        'status_wa_reminder', 'wa_reminder_sent_at', 'wa_reminder_error'
    ];

    protected $casts = [
        'detail_seragam' => 'array',
        'beli_paket' => 'boolean',
        'total_tagihan_manual' => 'decimal:2',
    ];

    public function setting()
    {
        return $this->belongsTo(SettingPenjualanSeragam::class, 'setting_id');
    }

    public function pembayarans()
    {
        return $this->hasMany(PembayaranSeragam::class, 'penjualan_seragam_id');
    }

    public function totalTerbayar()
    {
        return $this->pembayarans()->where('status', 'verified')->sum('jumlah_bayar');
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
     * Get detail for a specific seragam type
     */
    public function getSeragamDetail($type)
    {
        $details = $this->detail_seragam ?? [];
        return $details[$type] ?? ['ukuran' => '', 'status' => false];
    }

    /**
     * Generate unique payment token for online payment link
     */
    public function generatePaymentToken()
    {
        $this->payment_token = 'SRG-' . Str::random(24);
        $this->save();
        return $this->payment_token;
    }
}
