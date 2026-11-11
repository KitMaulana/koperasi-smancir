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

    /**
     * Request-level cache for Admin / Operator Anggota IDs (excluded from member & accounting counts).
     */
    public static ?array $cachedAdminOperatorIds = null;

    /**
     * Request-level cache for DanaTransit IDs associated with Admin / Operator accounts.
     */
    public static ?array $cachedAdminOperatorDanaTransitIds = null;

    /**
     * Reset static caches when User or Anggota records change.
     */
    public static function clearAdminOperatorCache(): void
    {
        static::$cachedAdminOperatorIds = null;
        static::$cachedAdminOperatorDanaTransitIds = null;
    }

    /**
     * Ambil daftar ID anggota yang merupakan akun Admin / Operator (bukan anggota koperasi).
     * Menggunakan DB::table agar bebas dari rekursi Eloquent Global Scope.
     */
    public static function getAdminOperatorAnggotaIds(bool $forceRefresh = false): array
    {
        if (static::$cachedAdminOperatorIds !== null && !$forceRefresh) {
            return static::$cachedAdminOperatorIds;
        }

        try {
            // 1. Anggota yang secara eksplisit memiliki kode ADM-* / ADMIN* atau nama ADMIN * / OPERATOR *
            $explicitAdminAnggotaIds = \Illuminate\Support\Facades\DB::table('anggotas')
                ->where(function ($q) {
                    $q->where('kode_anggota', 'like', 'ADM-%')
                      ->orWhere('kode_anggota', 'like', 'ADM_%')
                      ->orWhere('kode_anggota', 'like', 'ADMIN%')
                      ->orWhereRaw("UPPER(TRIM(nama_anggota)) LIKE 'ADMIN %'")
                      ->orWhereRaw("UPPER(TRIM(nama_anggota)) = 'ADMIN'")
                      ->orWhereRaw("UPPER(TRIM(nama_anggota)) LIKE 'OPERATOR %'")
                      ->orWhereRaw("LOWER(jenis_anggota) = 'operator'")
                      ->orWhereRaw("LOWER(jenis_anggota) LIKE 'admin%'");
                })
                ->pluck('id')
                ->toArray();

            // Auto-heal / sinkronisasi otomatis di hosting:
            // Jika ada akun operator eksplisit (seperti ADM-001 s/d ADM-004) yang role di tabel users masih 'guru'/'siswa',
            // otomatis sesuaikan role-nya menjadi 'admin' (Operator Sistem).
            if (!empty($explicitAdminAnggotaIds)) {
                \Illuminate\Support\Facades\DB::table('users')
                    ->whereIn('anggota_id', $explicitAdminAnggotaIds)
                    ->where('role', 'not like', 'admin%')
                    ->update(['role' => 'admin']);
            }

            // 2. User dengan role 'admin%' yang terhubung ke tabel anggotas,
            // HANYA dikecualikan jika anggota tersebut TIDAK memiliki transaksi simpanan/pinjaman aktif
            // (sehingga guru anggota koperasi asli yang merangkap tugas admin unit tetap aman 100% data simpanan & pinjamannya).
            $candidateUserAnggotaIds = \Illuminate\Support\Facades\DB::table('users')
                ->whereNotNull('anggota_id')
                ->where('role', 'like', 'admin%')
                ->pluck('anggota_id')
                ->toArray();

            $pureOperatorFromUsers = [];
            if (!empty($candidateUserAnggotaIds)) {
                $anggotaWithSimpanan = \Illuminate\Support\Facades\DB::table('simpanans')
                    ->whereIn('anggota_id', $candidateUserAnggotaIds)
                    ->pluck('anggota_id')
                    ->toArray();

                $anggotaWithPinjaman = \Illuminate\Support\Facades\DB::table('pinjamans')
                    ->whereIn('anggota_id', $candidateUserAnggotaIds)
                    ->pluck('anggota_id')
                    ->toArray();

                $activeTransactingMemberIds = array_unique(array_merge($anggotaWithSimpanan, $anggotaWithPinjaman));
                $pureOperatorFromUsers = array_diff($candidateUserAnggotaIds, $activeTransactingMemberIds);
            }

            static::$cachedAdminOperatorIds = array_values(
                array_unique(array_map('intval', array_merge($explicitAdminAnggotaIds, $pureOperatorFromUsers)))
            );
        } catch (\Throwable $e) {
            static::$cachedAdminOperatorIds = [];
        }

        return static::$cachedAdminOperatorIds;
    }

    /**
     * Ambil daftar ID DanaTransit yang berasal dari transaksi akun Admin / Operator.
     */
    public static function getAdminOperatorDanaTransitIds(bool $forceRefresh = false): array
    {
        if (static::$cachedAdminOperatorDanaTransitIds !== null && !$forceRefresh) {
            return static::$cachedAdminOperatorDanaTransitIds;
        }

        $excludedAnggotaIds = static::getAdminOperatorAnggotaIds($forceRefresh);
        if (empty($excludedAnggotaIds)) {
            static::$cachedAdminOperatorDanaTransitIds = [];
            return [];
        }

        try {
            $simpananIds = \Illuminate\Support\Facades\DB::table('simpanans')
                ->whereIn('anggota_id', $excludedAnggotaIds)
                ->pluck('id')
                ->toArray();

            $pinjamanIds = \Illuminate\Support\Facades\DB::table('pinjamans')
                ->whereIn('anggota_id', $excludedAnggotaIds)
                ->pluck('id')
                ->toArray();

            $angsuranIds = [];
            if (!empty($pinjamanIds)) {
                $angsuranIds = \Illuminate\Support\Facades\DB::table('angsurans')
                    ->whereIn('pinjaman_id', $pinjamanIds)
                    ->pluck('id')
                    ->toArray();
            }

            $dtIds = [];
            if (!empty($simpananIds)) {
                $dtIds = array_merge($dtIds, \Illuminate\Support\Facades\DB::table('dana_transits')
                    ->where('sumber', 'simpanan')
                    ->whereIn('referensi_id', $simpananIds)
                    ->pluck('id')
                    ->toArray());
            }
            if (!empty($pinjamanIds)) {
                $dtIds = array_merge($dtIds, \Illuminate\Support\Facades\DB::table('dana_transits')
                    ->where('sumber', 'pinjaman')
                    ->whereIn('referensi_id', $pinjamanIds)
                    ->pluck('id')
                    ->toArray());
            }
            if (!empty($angsuranIds)) {
                $dtIds = array_merge($dtIds, \Illuminate\Support\Facades\DB::table('dana_transits')
                    ->where('sumber', 'angsuran')
                    ->whereIn('referensi_id', $angsuranIds)
                    ->pluck('id')
                    ->toArray());
            }

            static::$cachedAdminOperatorDanaTransitIds = array_values(array_unique(array_map('intval', $dtIds)));
        } catch (\Throwable $e) {
            static::$cachedAdminOperatorDanaTransitIds = [];
        }

        return static::$cachedAdminOperatorDanaTransitIds;
    }

    /**
     * Cek apakah ID anggota tertentu merupakan akun Admin / Operator.
     */
    public static function isAdminOperatorId($anggotaId): bool
    {
        if (empty($anggotaId)) {
            return false;
        }
        return in_array((int) $anggotaId, static::getAdminOperatorAnggotaIds(), true);
    }

    /**
     * Cek apakah instance Anggota ini merupakan akun Admin / Operator.
     */
    public function isAdminOperator(): bool
    {
        return static::isAdminOperatorId($this->id);
    }

    /**
     * Ringkasan statistik akun Admin / Operator yang dikecualikan dari perhitungan anggota & akuntansi.
     */
    public static function getAdminOperatorSummary(): array
    {
        $excludedIds = static::getAdminOperatorAnggotaIds();
        $totalAdminUsers = \Illuminate\Support\Facades\DB::table('users')
            ->where('role', 'like', 'admin%')
            ->count();

        $excludedSimpananCount = 0;
        $excludedSimpananNominal = 0;
        $excludedPinjamanCount = 0;
        $excludedPinjamanNominal = 0;
        $excludedJournalCount = 0;

        if (!empty($excludedIds)) {
            $excludedSimpananCount = \Illuminate\Support\Facades\DB::table('simpanans')
                ->whereIn('anggota_id', $excludedIds)
                ->count();
            $masuk = \Illuminate\Support\Facades\DB::table('simpanans')
                ->whereIn('anggota_id', $excludedIds)
                ->where('jenis_transaksi', 'masuk')
                ->sum('jumlah');
            $keluar = \Illuminate\Support\Facades\DB::table('simpanans')
                ->whereIn('anggota_id', $excludedIds)
                ->where('jenis_transaksi', 'keluar')
                ->sum('jumlah');
            $excludedSimpananNominal = $masuk - $keluar;

            $excludedPinjamanCount = \Illuminate\Support\Facades\DB::table('pinjamans')
                ->whereIn('anggota_id', $excludedIds)
                ->count();
            $excludedPinjamanNominal = \Illuminate\Support\Facades\DB::table('pinjamans')
                ->whereIn('anggota_id', $excludedIds)
                ->sum('jumlah_pinjam');

            $excludedJournalCount = \Illuminate\Support\Facades\DB::table('accounting_journals')
                ->whereIn('anggota_id', $excludedIds)
                ->count();
        }

        return [
            'total_admin_users' => $totalAdminUsers,
            'excluded_anggota_ids' => $excludedIds,
            'excluded_anggota_count' => count($excludedIds),
            'excluded_simpanan_count' => $excludedSimpananCount,
            'excluded_simpanan_nominal' => $excludedSimpananNominal,
            'excluded_pinjaman_count' => $excludedPinjamanCount,
            'excluded_pinjaman_nominal' => $excludedPinjamanNominal,
            'excluded_journal_count' => $excludedJournalCount,
        ];
    }

    /**
     * Scope untuk menyertakan juga data Admin / Operator jika diperlukan oleh manajemen sistem.
     */
    public function scopeWithAdminOperators($query)
    {
        return $query->withoutGlobalScope('exclude_admin_operator');
    }

    /**
     * Scope khusus untuk hanya menampilkan baris Anggota yang terdeteksi sebagai Admin / Operator.
     */
    public function scopeOnlyAdminOperators($query)
    {
        $ids = static::getAdminOperatorAnggotaIds();
        return $query->withoutGlobalScope('exclude_admin_operator')
                     ->whereIn($this->getTable() . '.id', !empty($ids) ? $ids : [0]);
    }

    protected static function booted()
    {
        // Global Scope: Kecualikan akun Admin / Operator dari perhitungan jumlah anggota & daftar anggota koperasi
        static::addGlobalScope('exclude_admin_operator', function (\Illuminate\Database\Eloquent\Builder $builder) {
            $excludedIds = static::getAdminOperatorAnggotaIds();
            if (!empty($excludedIds)) {
                $builder->whereNotIn($builder->getModel()->getTable() . '.id', $excludedIds);
            }
        });

        static::saved(function () {
            static::clearAdminOperatorCache();
        });

        static::deleted(function () {
            static::clearAdminOperatorCache();
        });

        // When Anggota is created, automatically create a User account
        static::created(function ($anggota) {
            static::clearAdminOperatorCache();

            // Generate a dummy email if none is provided, to ensure User creation doesn't fail
            $emailToUse = !empty($anggota->email) ? $anggota->email : strtolower(str_replace(' ', '', $anggota->kode_anggota)) . '@budiutama.koperasi';

            // Determine role: if kode_anggota starts with ADM- or nama starts with ADMIN, set as admin operator
            $isAutoAdmin = str_starts_with(strtoupper((string) $anggota->kode_anggota), 'ADM-')
                || str_starts_with(strtoupper((string) $anggota->nama_anggota), 'ADMIN ')
                || strtoupper((string) $anggota->nama_anggota) === 'ADMIN';
            $roleToAssign = $isAutoAdmin ? 'admin' : $anggota->jenis_anggota;

            // Only create if we don't already have one with this email (to prevent unique constraint violation)
            if (!User::where('email', $emailToUse)->exists()) {
                $password = $anggota->customPassword ?: 'budiutama123';
                User::create([
                    'name' => $anggota->nama_anggota,
                    'email' => $emailToUse,
                    'password' => \Illuminate\Support\Facades\Hash::make($password),
                    'password_plain' => $password,
                    'role' => $roleToAssign,
                    'anggota_id' => $anggota->id,
                ]);
            }
            static::clearAdminOperatorCache();
        });

        // Before Anggota is deleted, clean up linked journals, transit rows, and User account
        static::deleting(function ($anggota) {
            $simpananIds = Simpanan::withoutGlobalScopes()
                ->where('anggota_id', $anggota->id)
                ->pluck('id');
            $pinjamanIds = Pinjaman::withoutGlobalScopes()
                ->where('anggota_id', $anggota->id)
                ->pluck('id');
            $angsuranIds = $pinjamanIds->isNotEmpty()
                ? Angsuran::withoutGlobalScopes()->whereIn('pinjaman_id', $pinjamanIds)->pluck('id')
                : collect();

            if ($simpananIds->isNotEmpty()) {
                DanaTransit::where('sumber', 'simpanan')->whereIn('referensi_id', $simpananIds)->delete();
            }
            if ($pinjamanIds->isNotEmpty()) {
                DanaTransit::where('sumber', 'pinjaman')->whereIn('referensi_id', $pinjamanIds)->delete();
            }
            if ($angsuranIds->isNotEmpty()) {
                DanaTransit::where('sumber', 'angsuran')->whereIn('referensi_id', $angsuranIds)->delete();
            }

            $journalIds = AccountingJournal::withoutGlobalScopes()
                ->where(function ($q) use ($anggota, $simpananIds, $pinjamanIds, $angsuranIds) {
                    $q->where('anggota_id', $anggota->id);
                    if ($simpananIds->isNotEmpty()) {
                        $q->orWhere(function ($sub) use ($simpananIds) {
                            $sub->where('source_model', 'Simpanan')->whereIn('source_id', $simpananIds);
                        });
                    }
                    if ($pinjamanIds->isNotEmpty()) {
                        $q->orWhere(function ($sub) use ($pinjamanIds) {
                            $sub->where('source_model', 'Pinjaman')->whereIn('source_id', $pinjamanIds);
                        });
                    }
                    if ($angsuranIds->isNotEmpty()) {
                        $q->orWhere(function ($sub) use ($angsuranIds) {
                            $sub->where('source_model', 'Angsuran')->whereIn('source_id', $angsuranIds);
                        });
                    }
                })
                ->pluck('id');

            if ($journalIds->isNotEmpty()) {
                AccountingJournalDetail::whereIn('accounting_journal_id', $journalIds)->delete();
                AccountingJournal::withoutGlobalScopes()->whereIn('id', $journalIds)->delete();
            }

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
