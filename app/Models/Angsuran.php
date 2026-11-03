<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class Angsuran extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'angsurans';
    protected $fillable = ['pinjaman_id', 'jumlah_bayar', 'bunga_jasa', 'pokok_angsuran', 'waktu_bayar'];

    protected static function booted()
    {
        // Kecualikan angsuran milik akun Admin / Operator dari perhitungan akuntansi & pendapatan jasa
        static::addGlobalScope('exclude_admin_operator', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $excludedIds = \App\Models\Anggota::getAdminOperatorAnggotaIds();
            if (!empty($excludedIds)) {
                $table = $builder->getModel()->getTable();
                $builder->whereNotExists(function ($query) use ($table, $excludedIds) {
                    $query->select(\Illuminate\Support\Facades\DB::raw(1))
                          ->from('pinjamans as p_excl')
                          ->whereColumn('p_excl.id', $table . '.pinjaman_id')
                          ->whereIn('p_excl.anggota_id', $excludedIds);
                });
            }
        });
    }

    public function pinjaman()
    {
        return $this->belongsTo(Pinjaman::class);
    }
}
