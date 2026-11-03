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

    protected static function booted()
    {
        // Kecualikan transaksi simpanan milik akun Admin / Operator dari perhitungan akuntansi & saldo
        static::addGlobalScope('exclude_admin_operator', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $excludedIds = \App\Models\Anggota::getAdminOperatorAnggotaIds();
            if (!empty($excludedIds)) {
                $table = $builder->getModel()->getTable();
                $builder->where(function ($q) use ($table, $excludedIds) {
                    $q->whereNull($table . '.anggota_id')
                      ->orWhereNotIn($table . '.anggota_id', $excludedIds);
                });
            }
        });
    }

    public function anggota()
    {
        return $this->belongsTo(Anggota::class);
    }
}
