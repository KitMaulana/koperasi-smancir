<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class SettingModulPelajaran extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'setting_modul_pelajarans';

    protected $fillable = [
        'tahun_pelajaran', 'jenis_modul', 'harga_paket', 'is_active'
    ];

    protected $casts = [
        'jenis_modul' => 'array',
        'harga_paket' => 'decimal:2',
        'is_active' => 'boolean',
    ];

    public function penjualans()
    {
        return $this->hasMany(PenjualanModul::class, 'setting_id');
    }

    public function getJenisModulList(): array
    {
        return $this->jenis_modul ?? [];
    }
}
