<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class DanaTransit extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'dana_transits';

    protected $fillable = [
        'jenis',
        'jumlah',
        'keterangan',
        'sumber',
        'referensi_id',
        'accounting_account_id',
        'waktu_transaksi',
        'exclude_calculation',
        'exclude_mode',
    ];

    protected $casts = [
        'exclude_calculation' => 'boolean',
    ];

    protected static function booted()
    {
        // Kecualikan dana transit yang berasal dari transaksi akun Admin / Operator
        static::addGlobalScope('exclude_admin_operator', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $excludedDtIds = \App\Models\Anggota::getAdminOperatorDanaTransitIds();
            if (!empty($excludedDtIds)) {
                $builder->whereNotIn($builder->getModel()->getTable() . '.id', $excludedDtIds);
            }
        });
    }

    public function account()
    {
        return $this->belongsTo(AccountingAccount::class, 'accounting_account_id');
    }
}
