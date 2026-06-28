<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class SeragamWaSiswa extends Model
{
    protected $table = 'seragam_wa_siswas';

    protected $fillable = [
        'setting_id',
        'nama_lengkap',
        'jalur_pendaftaran',
        'no_wa_anak',
        'no_wa_ortu',
        'status_wa',
        'wa_sent_at',
        'wa_error',
        'wa_message_id',
    ];

    /**
     * Relationship to SettingPenjualanSeragam (academic year).
     */
    public function setting()
    {
        return $this->belongsTo(SettingPenjualanSeragam::class, 'setting_id');
    }

    /**
     * Clean and format phone numbers before saving.
     */
    public function setNoWaAnakAttribute($value)
    {
        $this->attributes['no_wa_anak'] = $this->formatPhoneNumber($value);
    }

    public function setNoWaOrtuAttribute($value)
    {
        $this->attributes['no_wa_ortu'] = $this->formatPhoneNumber($value);
    }

    private function formatPhoneNumber($value)
    {
        if (empty($value)) {
            return null;
        }

        $clean = preg_replace('/[^0-9]/', '', $value);
        if (str_starts_with($clean, '0')) {
            return '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            return '62' . $clean;
        }

        return $clean;
    }
}
