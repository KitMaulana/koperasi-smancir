<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class Angsuran extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'angsurans';
    protected $fillable = ['pinjaman_id', 'jumlah_bayar', 'bunga_jasa', 'pokok_angsuran', 'waktu_bayar'];

    public function pinjaman()
    {
        return $this->belongsTo(Pinjaman::class);
    }
}
