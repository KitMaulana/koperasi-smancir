<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ImportLog extends Model
{
    protected $table = 'import_logs';

    protected $fillable = [
        'tipe',
        'user_id',
        'filename',
        'setting_id',
        'summary',
        'detail',
        'backup_file',
    ];

    protected $casts = [
        'summary' => 'array',
        'detail' => 'array',
    ];

    public function user()
    {
        return $this->belongsTo(\App\Models\User::class);
    }

    public function setting()
    {
        return $this->belongsTo(\App\Models\SettingPenjualanSeragam::class, 'setting_id');
    }
}
