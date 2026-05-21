<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappSetting extends Model
{
    protected $fillable = [
        'fonnte_token',
        'template_simpanan',
        'template_pinjaman',
        'template_angsuran',
        'is_active',
    ];
}
