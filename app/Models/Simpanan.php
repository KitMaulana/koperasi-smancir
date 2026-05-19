<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class Simpanan extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $fillable = ['anggota_id', 'jenis_transaksi', 'jenis_simpanan', 'jumlah', 'waktu_transaksi'];

    public function anggota()
    {
        return $this->belongsTo(Anggota::class);
    }
}
