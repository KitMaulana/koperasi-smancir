<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class AccountingJournal extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $fillable = ['transaction_date', 'reference_code', 'description', 'source_model', 'source_id', 'anggota_id', 'is_opening'];

    protected static function booted()
    {
        // Kecualikan jurnal akuntansi yang berasal dari akun Admin / Operator (bukan anggota koperasi)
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

    public function details()
    {
        return $this->hasMany(AccountingJournalDetail::class);
    }
}
