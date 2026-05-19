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

    public function details()
    {
        return $this->hasMany(AccountingJournalDetail::class);
    }
}
