<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class WhatsappNotification extends Model
{
    protected $fillable = [
        'anggota_id',
        'jenis_transaksi',
        'transaksi_id',
        'no_hp',
        'pesan',
        'payload',
        'status',
        'message_id',
        'response_log',
        'sent_at',
    ];

    protected $casts = [
        'sent_at' => 'datetime',
        'payload' => 'array',
    ];

    public function anggota()
    {
        return $this->belongsTo(\App\Models\Anggota::class, 'anggota_id');
    }
}
