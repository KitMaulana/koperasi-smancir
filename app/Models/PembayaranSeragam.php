<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class PembayaranSeragam extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'pembayaran_seragams';

    protected $fillable = [
        'penjualan_seragam_id', 'jumlah_bayar', 'tanggal_bayar', 'waktu_bayar', 'keterangan',
        'status', 'bukti_transfer', 'nominal_transfer',
        'status_wa_konfirmasi', 'wa_konfirmasi_sent_at', 'wa_konfirmasi_error'
    ];

    protected $casts = [
        'tanggal_bayar' => 'date',
        'waktu_bayar' => 'datetime',
    ];

    public function penjualan()
    {
        return $this->belongsTo(PenjualanSeragam::class, 'penjualan_seragam_id');
    }
}
