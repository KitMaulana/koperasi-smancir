<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class DataPenting extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'nama_file',
        'link_drive',
        'is_guru',
        'is_siswa',
    ];

    protected $casts = [
        'is_guru' => 'boolean',
        'is_siswa' => 'boolean',
    ];
}
