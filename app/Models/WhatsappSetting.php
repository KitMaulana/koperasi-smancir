<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappSetting extends Model
{
    protected $fillable = [
        'fonnte_token',
        'kirimin_api_key',
        'kirimin_device_id',
        'template_simpanan',
        'template_simpanan_id',
        'template_pinjaman',
        'template_pinjaman_id',
        'template_angsuran',
        'template_angsuran_id',
        'is_active',
    ];
}
