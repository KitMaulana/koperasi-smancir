<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class BukuKasSeragam extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    use HasFactory;

    protected $fillable = [
        'tanggal',
        'keterangan',
        'kredit', // Pemasukan
        'debit',  // Pengeluaran
        'tahun_pelajaran',
    ];

    protected $casts = [
        'tanggal' => 'date',
    ];
}
