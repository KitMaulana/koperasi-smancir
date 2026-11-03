<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class AccountingJournalDetail extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $fillable = ['accounting_journal_id', 'accounting_account_id', 'debit', 'credit'];

    protected static function booted()
    {
        // Kecualikan detail jurnal yang induk jurnalnya terkait dengan akun Admin / Operator
        static::addGlobalScope('exclude_admin_operator', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $excludedIds = \App\Models\Anggota::getAdminOperatorAnggotaIds();
            if (!empty($excludedIds)) {
                $detailTable = $builder->getModel()->getTable();
                $builder->whereNotExists(function ($query) use ($detailTable, $excludedIds) {
                    $query->select(\Illuminate\Support\Facades\DB::raw(1))
                          ->from('accounting_journals as aj_excl')
                          ->whereColumn('aj_excl.id', $detailTable . '.accounting_journal_id')
                          ->whereIn('aj_excl.anggota_id', $excludedIds);
                });
            }
        });
    }

    public function journal()
    {
        return $this->belongsTo(AccountingJournal::class, 'accounting_journal_id');
    }

    public function account()
    {
        return $this->belongsTo(AccountingAccount::class, 'accounting_account_id');
    }
}
