<?php

namespace App\Models;

use Spatie\Activitylog\Traits\LogsActivity;
use Spatie\Activitylog\LogOptions;

use Illuminate\Database\Eloquent\Model;
use App\Models\User;
use Illuminate\Support\Facades\Hash;

class Anggota extends Model
{
    use LogsActivity;

    public function getActivitylogOptions(): LogOptions
    {
        return LogOptions::defaults()->logAll()->logOnlyDirty()->dontSubmitEmptyLogs();
    }

    protected $fillable = [
        'kode_anggota',
        'nama_anggota',
        'jenis_anggota',
        'jenis_kelamin',
        'kelas',
        'alamat',
        'no_hp',
        'email',
        'status',
    ];

    /**
     * Transient property to hold custom password during creation.
     * Not persisted to DB.
     */
    public $customPassword = null;

    /**
     * Flag to prevent infinite delete loop between Anggota ↔ User.
     */
    public static $isSyncing = false;

    protected static function booted()
    {
        // When Anggota is created, automatically create a User account
        static::created(function ($anggota) {
            // Generate a dummy email if none is provided, to ensure User creation doesn't fail
            $emailToUse = !empty($anggota->email) ? $anggota->email : strtolower(str_replace(' ', '', $anggota->kode_anggota)) . '@budiutama.koperasi';

            // Only create if we don't already have one with this email (to prevent unique constraint violation)
            if (!User::where('email', $emailToUse)->exists()) {
                $password = $anggota->customPassword ?: 'budiutama123';
                User::create([
                    'name' => $anggota->nama_anggota,
                    'email' => $emailToUse,
                    'password' => \Illuminate\Support\Facades\Hash::make($password),
                    'password_plain' => $password,
                    'role' => $anggota->jenis_anggota,
                    'anggota_id' => $anggota->id,
                ]);
            }
        });

        // When Anggota is deleted, also delete the linked User account
        static::deleting(function ($anggota) {
            if (static::$isSyncing) return;

            static::$isSyncing = true;
            if (!empty($anggota->email)) {
                User::where('email', $anggota->email)->delete();
            }
            // Also try by anggota_id
            User::where('anggota_id', $anggota->id)->delete();
            static::$isSyncing = false;
        });

        // When Anggota is updated, sync changes to the linked User
        static::updated(function ($anggota) {
            $user = User::where('anggota_id', $anggota->id)->first();
            if ($user && !static::$isSyncing) {
                static::$isSyncing = true;
                
                $user->name = $anggota->nama_anggota;
                
                // Only sync role if the user currently has a basic role (guru/siswa)
                // This prevents admin roles from being overwritten during member updates
                if (in_array($user->role, ['guru', 'siswa'])) {
                    $user->role = $anggota->jenis_anggota;
                }
                
                // If email changed, update it (only if it doesn't conflict)
                if (!empty($anggota->email) && $anggota->email != $user->email) {
                    if (!User::where('email', $anggota->email)->where('id', '!=', $user->id)->exists()) {
                        $user->email = $anggota->email;
                    }
                }

                // If custom password is provided during edit, update it
                if (!empty($anggota->customPassword)) {
                    $user->password = \Illuminate\Support\Facades\Hash::make($anggota->customPassword);
                    $user->password_plain = $anggota->customPassword;
                }

                $user->save();
                static::$isSyncing = false;
            }
        });
    }

    public function user()
    {
        return $this->hasOne(User::class, 'anggota_id');
    }

    public function simpanans()
    {
        return $this->hasMany(Simpanan::class);
    }

    public function pinjamans()
    {
        return $this->hasMany(Pinjaman::class);
    }

    public function getNoHpAttribute($value)
    {
        if (empty($value)) {
            return $value;
        }

        $clean = preg_replace('/[^0-9]/', '', $value);
        if (str_starts_with($clean, '0')) {
            return '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            return '62' . $clean;
        }

        return $clean;
    }

    public function setNoHpAttribute($value)
    {
        if (empty($value)) {
            $this->attributes['no_hp'] = null;
            return;
        }

        $clean = preg_replace('/[^0-9]/', '', $value);
        if (str_starts_with($clean, '0')) {
            $clean = '62' . substr($clean, 1);
        } elseif (str_starts_with($clean, '8')) {
            $clean = '62' . $clean;
        }

        $this->attributes['no_hp'] = $clean;
    }
}
