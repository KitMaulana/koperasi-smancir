<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class SettingPenjualanSeragam extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'setting_penjualan_seragams';

    protected $fillable = [
        'tahun_pelajaran', 'jenis_seragam', 'harga_paket', 'is_active', 'deskripsi_publik',
        'no_wa_admin', 'pesan_wa_default', 'is_portal_aktif', 'list_jalur'
    ];

    protected $casts = [
        'jenis_seragam' => 'array',
        'harga_paket' => 'decimal:2',
        'is_active' => 'boolean',
        'is_portal_aktif' => 'boolean',
        'list_jalur' => 'array',
    ];

    public function penjualans()
    {
        return $this->hasMany(PenjualanSeragam::class, 'setting_id');
    }

    /**
     * Get array of jenis seragam names
     */
    public function getJenisSeragamList(): array
    {
        return $this->jenis_seragam ?? [];
    }

    /**
     * Get array of jalur (pathway) choices
     */
    public function getListJalur(): array
    {
        return $this->list_jalur ?? [
            'Zonasi',
            'Domisili Wilayah',
            'Prestasi',
            'Afirmasi',
            'Perpindahan Tugas',
            'Tambahan',
            'Jalur Lainnya'
        ];
    }
}
