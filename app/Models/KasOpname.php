<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Spatie\Activitylog\LogOptions;
use Spatie\Activitylog\Traits\LogsActivity;

/**
 * Berita acara kas opname: uang fisik yang dihitung vs saldo Buku Kas (Dana Transit) pada tanggal yang sama.
 */
class KasOpname extends Model
{
    use LogsActivity;

    /** Pecahan uang rupiah yang dihitung saat kas opname (kertas & logam). */
    public const PECAHAN = [100000, 50000, 20000, 10000, 5000, 2000, 1000, 500, 200, 100];

    protected $fillable = [
        'tanggal', 'rincian_pecahan', 'total_tunai', 'saldo_bank', 'lain_lain', 'keterangan_lain',
        'saldo_fisik', 'saldo_buku', 'saldo_neraca', 'selisih', 'catatan', 'user_id',
    ];

    protected $casts = [
        'tanggal' => 'date',
        'rincian_pecahan' => 'array',
        'total_tunai' => 'float',
        'saldo_bank' => 'float',
        'lain_lain' => 'float',
        'saldo_fisik' => 'float',
        'saldo_buku' => 'float',
        'saldo_neraca' => 'float',
        'selisih' => 'float',
    ];

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    /** 'cocok' | 'lebih' (fisik > buku) | 'kurang' (fisik < buku) */
    public function getStatusAttribute(): string
    {
        if (abs($this->selisih) < 1) {
            return 'cocok';
        }

        return $this->selisih > 0 ? 'lebih' : 'kurang';
    }
}
