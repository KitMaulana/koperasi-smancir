<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class PembayaranModul extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'pembayaran_moduls';

    protected $fillable = [
        'penjualan_modul_id', 'jumlah_bayar', 'tanggal_bayar', 'waktu_bayar', 'keterangan'
    ];

    protected $casts = [
        'tanggal_bayar' => 'date',
        'waktu_bayar' => 'datetime',
    ];

    public function penjualan()
    {
        return $this->belongsTo(PenjualanModul::class, 'penjualan_modul_id');
    }
}
