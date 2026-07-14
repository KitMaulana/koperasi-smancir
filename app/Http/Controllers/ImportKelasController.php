<?php

namespace App\Http\Controllers;

use App\Models\PenjualanSeragam;
use App\Models\SettingPenjualanSeragam;
use App\Models\ImportLog;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ImportKelasController extends Controller
{
    /**
     * Normalisasi nilai jenis kelamin ke 'L' atau 'P'.
     * Return null jika tidak dikenali.
     */
    private function normalizeGender(?string $value): ?string
    {
        if ($value === null) return null;
        $v = strtoupper(trim($value));
        if ($v === '') return null;

        $maleAliases = ['L', 'LAKI-LAKI', 'LAKI - LAKI', 'LAKI', 'M', 'MALE'];
        $femaleAliases = ['P', 'PEREMPUAN', 'F', 'FEMALE', 'WANITA'];

        if (in_array($v, $maleAliases)) return 'L';
        if (in_array($v, $femaleAliases)) return 'P';

        return null; // tidak dikenali
    }

    /**
     * Normalisasi nama untuk matching: lowercase, hapus tanda petik/titik,
     * collapse multiple spaces, trim.
     */
    private function normalizeName(string $name): string
    {
        $name = mb_strtolower(trim($name));
        // Hapus tanda petik dan titik
        $name = str_replace(["'", "'", "'", '"', '"', '"', '.'], '', $name);
        // Collapse multiple spaces
        $name = preg_replace('/\s+/', ' ', $name);
        return trim($name);
    }

    /**
     * Cek apakah nilai kosong (null, empty string, atau whitespace-only)
     */
    private function isBlank(?string $value): bool
    {
        return $value === null || trim($value) === '';
    }

    /**
     * Strip UTF-8 BOM dari string
     */
    private function stripBom(string $text): string
    {
        return preg_replace('/^\xEF\xBB\xBF/', '', $text);
    }

    /**
     * Parse CSV file dan return array of rows.
     * Return ['rows' => [...], 'errors' => [...]]
     */
    private function parseCsv(string $filePath): array
    {
        $rows = [];
        $errors = [];

        $handle = fopen($filePath, 'r');
        if ($handle === false) {
            return ['rows' => [], 'errors' => ['Gagal membuka file CSV.']];
        }

        // Read header
        $headerLine = fgets($handle);
        if ($headerLine === false) {
            fclose($handle);
            return ['rows' => [], 'errors' => ['File CSV kosong.']];
        }

        // Strip BOM
        $headerLine = $this->stripBom($headerLine);
        $headerLine = trim($headerLine);

        // Parse header
        $header = str_getcsv($headerLine);
        $header = array_map(function ($h) {
            return strtolower(trim($h));
        }, $header);

        // Validasi header
        $requiredHeaders = ['nisn', 'nama', 'lp', 'kelas'];
        if ($header !== $requiredHeaders) {
            fclose($handle);
            return ['rows' => [], 'errors' => [
                'Header CSV tidak sesuai. Diharapkan: nisn,nama,lp,kelas — Ditemukan: ' . implode(',', $header)
            ]];
        }

        $lineNumber = 1; // header sudah baris 1
        while (($data = fgetcsv($handle)) !== false) {
            $lineNumber++;

            // Skip baris kosong
            if (count($data) === 1 && trim($data[0]) === '') continue;

            if (count($data) < 4) {
                $errors[] = "Baris {$lineNumber}: kolom kurang dari 4 (ditemukan " . count($data) . ")";
                continue;
            }

            $nisn = trim($data[0]);
            $nama = trim($data[1]);
            $lp = trim($data[2]);
            $kelas = trim($data[3]);

            // Validasi LP
            $normalizedGender = $this->normalizeGender($lp);
            if ($normalizedGender === null) {
                $errors[] = "Baris {$lineNumber}: nilai kolom lp tidak dikenali: '{$lp}' (nama: {$nama})";
                continue;
            }

            $rows[] = [
                'line' => $lineNumber,
                'nisn' => $nisn,
                'nama' => $nama,
                'lp_raw' => $lp,
                'lp' => $normalizedGender,
                'kelas' => $kelas,
            ];
        }

        fclose($handle);
        return ['rows' => $rows, 'errors' => $errors];
    }

    /**
     * Halaman index: form upload CSV
     */
    public function index()
    {
        $settings = SettingPenjualanSeragam::orderBy('id', 'desc')->get();

        // Cari file CSV yang ada di storage/app/
        $existingFiles = [];
        $importPath = storage_path('app/import');
        $storagePath = storage_path('app');

        // Cek folder import
        if (is_dir($importPath)) {
            foreach (glob($importPath . '/*.csv') as $file) {
                $existingFiles[] = [
                    'path' => 'import/' . basename($file),
                    'name' => 'import/' . basename($file),
                    'size' => filesize($file),
                ];
            }
        }

        // Cek root storage/app
        foreach (glob($storagePath . '/*.csv') as $file) {
            $existingFiles[] = [
                'path' => basename($file),
                'name' => basename($file),
                'size' => filesize($file),
            ];
        }

        // Log history
        $importLogs = ImportLog::where('tipe', 'import_kelas')
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('import-kelas.index', compact('settings', 'existingFiles', 'importLogs'));
    }

    /**
     * Preview: dry-run tanpa menyentuh database
     */
    public function preview(Request $request)
    {
        $request->validate([
            'setting_id' => 'required|exists:setting_penjualan_seragams,id',
            'overwrite_kelas' => 'nullable|boolean',
        ]);

        $settingId = $request->input('setting_id');
        $overwriteKelas = $request->boolean('overwrite_kelas');

        // Tentukan file CSV
        $filePath = null;
        if ($request->hasFile('csv_file')) {
            $request->validate([
                'csv_file' => 'required|file|mimes:csv,txt|max:2048',
            ]);
            $uploaded = $request->file('csv_file');
            // Simpan sementara
            $tempName = 'temp_import_kelas_' . time() . '.csv';
            $storedPath = $uploaded->storeAs('import', $tempName);
            $filePath = Storage::disk('local')->path($storedPath);
            $csvFilename = $uploaded->getClientOriginalName();
        } elseif ($request->input('existing_file')) {
            $filePath = storage_path('app/' . $request->input('existing_file'));
            if (!file_exists($filePath)) {
                return back()->with('error', 'File tidak ditemukan: ' . $request->input('existing_file'));
            }
            $csvFilename = basename($filePath);
        } else {
            return back()->with('error', 'Pilih file CSV untuk diimport.');
        }

        // Parse CSV
        $parsed = $this->parseCsv($filePath);
        
        // Hapus file temp jika itu file upload baru
        if ($request->hasFile('csv_file') && file_exists($filePath)) {
            @unlink($filePath);
        }

        if (!empty($parsed['errors']) && empty($parsed['rows'])) {
            return back()->with('error', 'Gagal parse CSV: ' . implode('; ', $parsed['errors']));
        }

        $csvRows = $parsed['rows'];
        $csvErrors = $parsed['errors'];

        // Ambil semua siswa dari setting yang dipilih
        $students = PenjualanSeragam::where('setting_id', $settingId)->get();

        // Build index untuk matching
        $byNisn = [];
        $byName = [];
        foreach ($students as $student) {
            if (!$this->isBlank($student->nisn)) {
                $nisnKey = trim($student->nisn);
                $byNisn[$nisnKey] = $byNisn[$nisnKey] ?? [];
                $byNisn[$nisnKey][] = $student;
            }
            $nameKey = $this->normalizeName($student->nama_siswa);
            $byName[$nameKey] = $byName[$nameKey] ?? [];
            $byName[$nameKey][] = $student;
        }

        // Klasifikasi hasil
        $matched = [];       // Siap update
        $notFound = [];      // Tidak ditemukan
        $ambiguous = [];     // Ambigu (>1 match)
        $skippedKelas = [];  // Kelas sudah terisi
        $genderMismatch = []; // JK berbeda
        $genderFill = 0;     // JK kosong, akan diisi
        $genderMatch = 0;    // JK sudah sesuai
        $genderEmpty = 0;    // JK kosong di DB, akan diisi

        foreach ($csvRows as $csvRow) {
            $matchedStudent = null;
            $matchMethod = null;

            // Prioritas 1: NISN
            if (!empty($csvRow['nisn']) && isset($byNisn[$csvRow['nisn']])) {
                $candidates = $byNisn[$csvRow['nisn']];
                if (count($candidates) === 1) {
                    $matchedStudent = $candidates[0];
                    $matchMethod = 'NISN';
                } else {
                    // Multiple students with same NISN (seharusnya jarang)
                    $ambiguous[] = [
                        'csv' => $csvRow,
                        'candidates' => $candidates->map(function ($s) {
                            return ['id' => $s->id, 'nama' => $s->nama_siswa, 'nisn' => $s->nisn, 'kelas' => $s->kelas];
                        })->toArray(),
                        'reason' => 'NISN cocok ke ' . count($candidates) . ' record',
                    ];
                    continue;
                }
            }

            // Prioritas 2: Nama (jika NISN tidak match)
            if ($matchedStudent === null) {
                $nameKey = $this->normalizeName($csvRow['nama']);
                if (isset($byName[$nameKey])) {
                    $candidates = $byName[$nameKey];
                    if (count($candidates) === 1) {
                        $matchedStudent = $candidates[0];
                        $matchMethod = 'Nama';
                    } else {
                        $ambiguous[] = [
                            'csv' => $csvRow,
                            'candidates' => array_map(function ($s) {
                                return ['id' => $s->id, 'nama' => $s->nama_siswa, 'nisn' => $s->nisn, 'kelas' => $s->kelas];
                            }, $candidates),
                            'reason' => 'Nama cocok ke ' . count($candidates) . ' record',
                        ];
                        continue;
                    }
                }
            }

            // Tidak ditemukan
            if ($matchedStudent === null) {
                $notFound[] = $csvRow;
                continue;
            }

            // Cek kelas sudah terisi
            if (!$this->isBlank($matchedStudent->kelas) && !$overwriteKelas) {
                $skippedKelas[] = [
                    'csv' => $csvRow,
                    'db' => [
                        'id' => $matchedStudent->id,
                        'nama' => $matchedStudent->nama_siswa,
                        'nisn' => $matchedStudent->nisn,
                        'kelas' => $matchedStudent->kelas,
                    ],
                    'match_method' => $matchMethod,
                ];
                continue;
            }

            // Analisis gender
            $dbGender = $this->isBlank($matchedStudent->jenis_kelamin) ? null : strtoupper(trim($matchedStudent->jenis_kelamin));
            $csvGender = $csvRow['lp'];
            $genderAction = 'none';

            if ($dbGender === null) {
                $genderAction = 'fill';
                $genderFill++;
            } elseif ($dbGender === $csvGender) {
                $genderAction = 'match';
                $genderMatch++;
            } else {
                $genderAction = 'mismatch';
                $genderMismatch[] = [
                    'student_id' => $matchedStudent->id,
                    'nama_db' => $matchedStudent->nama_siswa,
                    'nisn' => $matchedStudent->nisn,
                    'db_gender' => $dbGender,
                    'csv_gender' => $csvGender,
                    'csv_nama' => $csvRow['nama'],
                    'csv_kelas' => $csvRow['kelas'],
                    'match_method' => $matchMethod,
                ];
            }

            $matched[] = [
                'student_id' => $matchedStudent->id,
                'nama_csv' => $csvRow['nama'],
                'nama_db' => $matchedStudent->nama_siswa,
                'nisn' => $csvRow['nisn'],
                'kelas_baru' => $csvRow['kelas'],
                'kelas_lama' => $matchedStudent->kelas,
                'jk_db' => $dbGender,
                'jk_csv' => $csvGender,
                'gender_action' => $genderAction,
                'match_method' => $matchMethod,
            ];
        }

        // Ringkasan per rombel
        $perRombel = [];
        foreach ($matched as $m) {
            $kelas = $m['kelas_baru'];
            if (!isset($perRombel[$kelas])) {
                $perRombel[$kelas] = 0;
            }
            $perRombel[$kelas]++;
        }
        ksort($perRombel);

        // Data untuk view
        $setting = SettingPenjualanSeragam::find($settingId);
        $settings = SettingPenjualanSeragam::orderBy('id', 'desc')->get();

        // Simpan data preview ke session untuk commit
        $previewData = [
            'setting_id' => $settingId,
            'overwrite_kelas' => $overwriteKelas,
            'matched' => $matched,
            'not_found' => $notFound,
            'ambiguous' => $ambiguous,
            'skipped_kelas' => $skippedKelas,
            'gender_mismatch' => $genderMismatch,
            'gender_fill' => $genderFill,
            'gender_match' => $genderMatch,
            'csv_errors' => $csvErrors,
            'per_rombel' => $perRombel,
            'csv_filename' => $csvFilename,
            'total_csv' => count($csvRows),
            'total_db' => $students->count(),
        ];

        session(['import_kelas_preview' => $previewData]);

        $existingFiles = [];
        $importLogs = ImportLog::where('tipe', 'import_kelas')
            ->with('user')
            ->orderBy('created_at', 'desc')
            ->take(10)
            ->get();

        return view('import-kelas.index', array_merge($previewData, [
            'preview' => true,
            'setting' => $setting,
            'settings' => $settings,
            'existingFiles' => $existingFiles,
            'importLogs' => $importLogs,
        ]));
    }

    /**
     * Commit: jalankan update di database
     */
    public function commit(Request $request)
    {
        $previewData = session('import_kelas_preview');
        if (!$previewData) {
            return redirect()->route('import-kelas.index')->with('error', 'Sesi preview sudah kadaluarsa. Silakan preview ulang.');
        }

        $settingId = $previewData['setting_id'];
        $matched = $previewData['matched'];
        $genderMismatch = $previewData['gender_mismatch'];

        // Ambil ID gender mismatch yang dicentang user (cast ke int)
        $fixGenderIds = array_map('intval', $request->input('fix_gender', []));

        // === BACKUP ===
        $backupFilename = 'backup_siswa_seragam_' . date('Y-m-d_His') . '.csv';
        $backupDir = storage_path('app/backup');
        if (!is_dir($backupDir)) {
            mkdir($backupDir, 0755, true);
        }
        $backupPath = $backupDir . '/' . $backupFilename;

        $students = PenjualanSeragam::where('setting_id', $settingId)
            ->select('id', 'nisn', 'nama_siswa', 'kelas', 'jenis_kelamin')
            ->get();

        $backupHandle = fopen($backupPath, 'w');
        // BOM for Excel compatibility
        fwrite($backupHandle, "\xEF\xBB\xBF");
        fputcsv($backupHandle, ['id', 'nisn', 'nama_siswa', 'kelas', 'jenis_kelamin']);
        foreach ($students as $s) {
            fputcsv($backupHandle, [$s->id, $s->nisn, $s->nama_siswa, $s->kelas, $s->jenis_kelamin]);
        }
        fclose($backupHandle);

        // === COMMIT ===
        $updatedKelas = 0;
        $updatedGenderFill = 0;
        $updatedGenderFix = 0;
        $updatedPerRombel = [];
        $detailLog = [];

        try {
            DB::transaction(function () use (
                $matched, $genderMismatch, $fixGenderIds,
                &$updatedKelas, &$updatedGenderFill, &$updatedGenderFix,
                &$updatedPerRombel, &$detailLog
            ) {
                // Update matched students
                foreach ($matched as $m) {
                    $student = PenjualanSeragam::find($m['student_id']);
                    if (!$student) continue;

                    $changes = [];

                    // Update kelas (matched records sudah melewati filter skip di preview)
                    $oldKelas = $student->kelas;
                    $student->kelas = $m['kelas_baru'];
                    $changes['kelas'] = ['from' => $oldKelas, 'to' => $m['kelas_baru']];
                    $updatedKelas++;

                    $rombel = $m['kelas_baru'];
                    $updatedPerRombel[$rombel] = ($updatedPerRombel[$rombel] ?? 0) + 1;

                    // Update gender (fill empty)
                    if ($m['gender_action'] === 'fill') {
                        $student->jenis_kelamin = $m['jk_csv'];
                        $changes['jenis_kelamin'] = ['from' => null, 'to' => $m['jk_csv']];
                        $updatedGenderFill++;
                    }

                    if (!empty($changes)) {
                        $student->save();
                        $detailLog[] = [
                            'id' => $student->id,
                            'nama' => $student->nama_siswa,
                            'changes' => $changes,
                        ];
                    }
                }

                // Fix gender mismatches (yang dicentang user)
                foreach ($genderMismatch as $gm) {
                    if (in_array($gm['student_id'], $fixGenderIds)) {
                        $student = PenjualanSeragam::find($gm['student_id']);
                        if (!$student) continue;

                        $oldGender = $student->jenis_kelamin;
                        $student->jenis_kelamin = $gm['csv_gender'];
                        $student->save();
                        $updatedGenderFix++;

                        $detailLog[] = [
                            'id' => $student->id,
                            'nama' => $student->nama_siswa,
                            'changes' => [
                                'jenis_kelamin' => ['from' => $oldGender, 'to' => $gm['csv_gender']],
                            ],
                        ];
                    }
                }
            });
        } catch (\Exception $e) {
            return redirect()->route('import-kelas.index')->with('error', 'Gagal commit: ' . $e->getMessage() . ' — Semua perubahan dibatalkan (rollback).');
        }

        ksort($updatedPerRombel);

        // Simpan log
        $summary = [
            'total_csv' => $previewData['total_csv'],
            'total_db' => $previewData['total_db'],
            'matched' => count($matched),
            'not_found' => count($previewData['not_found']),
            'ambiguous' => count($previewData['ambiguous']),
            'skipped_kelas' => count($previewData['skipped_kelas']),
            'updated_kelas' => $updatedKelas,
            'gender_filled' => $updatedGenderFill,
            'gender_fixed' => $updatedGenderFix,
            'gender_match' => $previewData['gender_match'],
            'per_rombel' => $updatedPerRombel,
        ];

        ImportLog::create([
            'tipe' => 'import_kelas',
            'user_id' => auth()->id(),
            'filename' => $previewData['csv_filename'],
            'setting_id' => $previewData['setting_id'],
            'summary' => $summary,
            'detail' => $detailLog,
            'backup_file' => 'backup/' . $backupFilename,
        ]);

        // Clear session
        session()->forget('import_kelas_preview');

        return redirect()->route('import-kelas.index')->with('success', 'Import berhasil!')->with('commitResult', [
            'summary' => $summary,
            'backup_file' => $backupFilename,
        ]);
    }

    /**
     * Download CSV Template for Import Kelas
     */
    public function template()
    {
        $headers = [
            'Content-Type' => 'text/csv',
            'Content-Disposition' => 'attachment; filename="template_import_kelas.csv"',
        ];

        $columns = ['nisn', 'nama', 'lp', 'kelas'];

        $callback = function () use ($columns) {
            $file = fopen('php://output', 'w');
            // Write BOM for Excel UTF-8 compatibility
            fwrite($file, "\xEF\xBB\xBF");
            fputcsv($file, $columns);
            fputcsv($file, ['0105707917', "Aa'Zza Ahsana Aricha", 'P', 'X 1']);
            fputcsv($file, ['0108519161', 'Abdul Qodir Hasan', 'L', 'X 1']);
            fclose($file);
        };

        return response()->stream($callback, 200, $headers);
    }
}
