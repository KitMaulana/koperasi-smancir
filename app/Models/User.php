<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'password_plain',
        'role',
        'anggota_id',
    ];

    protected static function booted()
    {
        static::saved(function () {
            Anggota::clearAdminOperatorCache();
        });

        static::deleted(function () {
            Anggota::clearAdminOperatorCache();
        });

        // When User is deleted, also delete the linked Anggota
        static::deleting(function ($user) {
            if (Anggota::$isSyncing) return;

            Anggota::$isSyncing = true;
            if ($user->anggota_id) {
                Anggota::withoutGlobalScope('exclude_admin_operator')
                    ->where('id', $user->anggota_id)
                    ->delete();
            }
            Anggota::$isSyncing = false;
            Anggota::clearAdminOperatorCache();
        });

        // When User is updated, sync changes to the linked Anggota
        static::updated(function ($user) {
            Anggota::clearAdminOperatorCache();
            if (Anggota::$isSyncing) return;
            
            if ($user->anggota_id) {
                Anggota::$isSyncing = true;
                $anggota = Anggota::withoutGlobalScope('exclude_admin_operator')->find($user->anggota_id);
                if ($anggota) {
                    $anggota->nama_anggota = $user->name;
                    $anggota->email = $user->email;
                    // Note: We don't sync 'role' back to 'jenis_anggota' automatically 
                    // because admin roles do not map cleanly to 'guru'/'siswa' in Anggota.
                    $anggota->save();
                }
                Anggota::$isSyncing = false;
                Anggota::clearAdminOperatorCache();
            }
        });
    }

    public function anggota()
    {
        return $this->belongsTo(Anggota::class)->withoutGlobalScope('exclude_admin_operator');
    }

    /**
     * Apakah akun ini merupakan akun Operator / Admin (bukan anggota koperasi)
     */
    public function isOperatorAccount(): bool
    {
        return str_starts_with((string) $this->role, 'admin');
    }

    /**
     * Label posisi pengguna yang ramah pengguna
     */
    public function getRoleLabelAttribute(): string
    {
        $map = [
            'admin' => 'Super Admin (Operator Utama)',
            'admin_ksp' => 'Admin KSP (Operator Simpan Pinjam)',
            'admin_kopmart' => 'Admin Kopmart (Operator Toko)',
            'admin_tabsis' => 'Admin Tabsis (Operator Tabungan Siswa)',
            'admin_psas' => 'Admin PSAS (Operator PSAS)',
            'guru' => 'Anggota Guru',
            'siswa' => 'Anggota Siswa',
        ];
        return $map[$this->role] ?? strtoupper(str_replace('_', ' ', (string) $this->role));
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    public function isSuperAdmin()
    {
        return $this->role === 'admin';
    }

    public function isSpmSubmitter()
    {
        return str_starts_with($this->role, 'admin');
    }
}
