<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;

class Pinjaman extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $table = 'pinjamans';
    protected $fillable = [
        'anggota_id', 'parent_pinjaman_id', 'jumlah_pinjam', 'lama_angsuran',
        'bunga', 'status', 'tanggal_pinjam',
        'sisa_pokok_lama', 'jasa_lama', 'terbayar_pokok_lama', 'dana_cair'
    ];

    protected static function booted()
    {
        // Kecualikan pinjaman milik akun Admin / Operator dari perhitungan akuntansi & piutang
        static::addGlobalScope('exclude_admin_operator', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $excludedIds = \App\Models\Anggota::getAdminOperatorAnggotaIds();
            if (!empty($excludedIds)) {
                $table = $builder->getModel()->getTable();
                $builder->where(function ($q) use ($table, $excludedIds) {
                    $q->whereNull($table . '.anggota_id')
                      ->orWhereNotIn($table . '.anggota_id', $excludedIds);
                });
            }
        });
    }

    public function anggota()
    {
        return $this->belongsTo(Anggota::class);
    }

    public function angsurans()
    {
        return $this->hasMany(Angsuran::class);
    }

    public function parentPinjaman()
    {
        return $this->belongsTo(Pinjaman::class, 'parent_pinjaman_id');
    }

    public function topupPinjaman()
    {
        return $this->hasOne(Pinjaman::class, 'parent_pinjaman_id');
    }

    /**
     * Apakah pinjaman ini merupakan top-up dari pinjaman sebelumnya
     */
    public function isTopup()
    {
        return $this->parent_pinjaman_id !== null;
    }

    /**
     * Sisa pokok lama yang belum terbayar
     */
    public function sisaPokokLamaBelumLunas()
    {
        return max(0, $this->sisa_pokok_lama - $this->terbayar_pokok_lama);
    }

    /**
     * Apakah porsi pokok lama sudah lunas
     */
    public function pokokLamaSudahLunas()
    {
        if (!$this->isTopup()) return true;
        return $this->sisaPokokLamaBelumLunas() <= 0;
    }

    /**
     * Hitung total jasa per bulan (jasa baru + jasa lama jika masih berlaku)
     */
    public function hitungTotalJasaPerBulan()
    {
        $jasaBaru = $this->dana_cair * 0.005;
        $jasaLama = 0;

        if ($this->isTopup() && !$this->pokokLamaSudahLunas()) {
            $jasaLama = $this->jasa_lama;
        }

        return $jasaBaru + $jasaLama;
    }
}
