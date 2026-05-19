<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class AntrianPinjaman extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'antrian_pinjamans';

    protected $fillable = [
        'anggota_id',
        'nominal',
        'keterangan',
        'status',
        'tanggal_pengajuan',
        'tanggal_tersalurkan',
    ];

    public function anggota()
    {
        return $this->belongsTo(Anggota::class);
    }
}
