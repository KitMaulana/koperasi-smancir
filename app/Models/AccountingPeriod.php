<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class AccountingPeriod extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    use HasFactory;

    protected $fillable = ['year', 'month', 'is_closed', 'closed_at'];

    public static function isClosed($date)
    {
        $d = \Carbon\Carbon::parse($date);
        $year = $d->year;
        $month = $d->month;

        // Check if the specific month is closed
        $monthClosed = self::where('year', $year)->where('month', $month)->where('is_closed', true)->exists();
        if ($monthClosed) return true;

        // Check if the whole year is closed
        $yearClosed = self::where('year', $year)->where('month', 0)->where('is_closed', true)->exists();
        if ($yearClosed) return true;

        return false;
    }
}
