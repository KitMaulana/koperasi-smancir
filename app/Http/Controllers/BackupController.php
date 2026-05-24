<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Carbon;

class BackupController extends Controller
{
    /**
     * Directory where backups are stored
     */
    protected function backupPath()
    {
        $path = storage_path('app/backups');
        if (!File::isDirectory($path)) {
            File::makeDirectory($path, 0755, true);
        }
        return $path;
    }

    /**
     * Detect current database driver
     */
    protected function getDriver()
    {
        return Config::get('database.default');
    }

    /**
     * Get the SQLite database path
     */
    protected function sqlitePath()
    {
        return database_path('database.sqlite');
    }

    /**
     * Show backup management page
     */
    public function index()
    {
        $backups = $this->getBackupList();
        $driver = $this->getDriver();

        if ($driver === 'sqlite') {
            $dbSize = File::exists($this->sqlitePath()) ? File::size($this->sqlitePath()) : 0;
        } else {
            // For MySQL, estimate size from information_schema
            try {
                $dbName = Config::get('database.connections.mysql.database');
                $result = DB::select("SELECT SUM(data_length + index_length) AS size FROM information_schema.TABLES WHERE table_schema = ?", [$dbName]);
                $dbSize = $result[0]->size ?? 0;
            } catch (\Exception $e) {
                $dbSize = 0;
            }
        }

        return view('backup.index', compact('backups', 'dbSize', 'driver'));
    }

    /**
     * Create a new backup
     */
    public function store(Request $request)
    {
        $driver = $this->getDriver();
        $timestamp = Carbon::now()->format('Y-m-d_H-i-s');
        $label = $request->input('label', '');
        $labelSlug = $label ? '_' . preg_replace('/[^a-zA-Z0-9_-]/', '', str_replace(' ', '-', $label)) : '';

        try {
            if ($driver === 'sqlite') {
                return $this->backupSqlite($timestamp, $labelSlug);
            } else {
                return $this->backupMysql($timestamp, $labelSlug);
            }
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal membuat backup: ' . $e->getMessage());
        }
    }

    /**
     * Backup SQLite database (file copy)
     */
    protected function backupSqlite($timestamp, $labelSlug)
    {
        $dbFile = $this->sqlitePath();
        if (!File::exists($dbFile)) {
            return back()->with('error', 'File database SQLite tidak ditemukan!');
        }

        $filename = "backup_{$timestamp}{$labelSlug}.sqlite";
        $destination = $this->backupPath() . DIRECTORY_SEPARATOR . $filename;
        File::copy($dbFile, $destination);

        // Auto-download after creating
        return response()->download($destination, $filename);
    }

    /**
     * Check if exec function is enabled and not disabled in php.ini
     */
    protected function isExecEnabled()
    {
        if (!function_exists('exec')) {
            return false;
        }

        try {
            $disabled = explode(',', ini_get('disable_functions'));
            $disabled = array_map('trim', $disabled);
            return !in_array('exec', $disabled);
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * Backup MySQL database (mysqldump via PHP)
     */
    protected function backupMysql($timestamp, $labelSlug)
    {
        $filename = "backup_{$timestamp}{$labelSlug}.sql";
        $destination = $this->backupPath() . DIRECTORY_SEPARATOR . $filename;

        $host = Config::get('database.connections.mysql.host');
        $port = Config::get('database.connections.mysql.port', '3306');
        $database = Config::get('database.connections.mysql.database');
        $username = Config::get('database.connections.mysql.username');
        $password = Config::get('database.connections.mysql.password');

        if ($this->isExecEnabled()) {
            // Try mysqldump first
            $mysqldumpPath = $this->findMysqldump();

            if ($mysqldumpPath) {
                $command = sprintf(
                    '%s --host=%s --port=%s --user=%s --password=%s --single-transaction --routines --triggers %s > %s 2>&1',
                    escapeshellarg($mysqldumpPath),
                    escapeshellarg($host),
                    escapeshellarg($port),
                    escapeshellarg($username),
                    escapeshellarg($password),
                    escapeshellarg($database),
                    escapeshellarg($destination)
                );

                exec($command, $output, $returnCode);

                if ($returnCode === 0 && File::exists($destination) && File::size($destination) > 0) {
                    return response()->download($destination, $filename);
                }
            }
        }

        // Fallback: PHP-based export
        return $this->backupMysqlPhp($destination, $filename);
    }

    /**
     * Fallback: Export MySQL using PHP PDO (no mysqldump needed)
     */
    protected function backupMysqlPhp($destination, $filename)
    {
        $tables = DB::select('SHOW TABLES');
        $dbName = Config::get('database.connections.mysql.database');

        $sql = "-- Backup Database: {$dbName}\n";
        $sql .= "-- Tanggal: " . Carbon::now()->format('Y-m-d H:i:s') . "\n";
        $sql .= "-- Engine: MySQL (PHP Export)\n\n";
        $sql .= "SET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $table) {
            $tableArray = (array) $table;
            $tableName = reset($tableArray); // Safe dynamic table name parsing

            // Skip Laravel internal tables that shouldn't be restored blindly
            if (in_array($tableName, ['migrations'])) {
                continue;
            }

            // Get CREATE TABLE statement
            $createTable = DB::select("SHOW CREATE TABLE `{$tableName}`");
            $sql .= "DROP TABLE IF EXISTS `{$tableName}`;\n";
            
            $createTableArray = (array) $createTable[0];
            $createTableSql = $createTableArray['Create Table'] ?? $createTableArray['create table'] ?? '';
            if (empty($createTableSql)) {
                foreach ($createTableArray as $k => $v) {
                    if (strtolower($k) === 'create table') {
                        $createTableSql = $v;
                        break;
                    }
                }
            }

            $sql .= $createTableSql . ";\n\n";

            // Get all rows
            $rows = DB::select("SELECT * FROM `{$tableName}`");
            if (count($rows) > 0) {
                $columns = array_keys((array) $rows[0]);
                $columnList = '`' . implode('`, `', $columns) . '`';

                // Batch inserts for performance
                $batchSize = 100;
                $batches = array_chunk($rows, $batchSize);

                foreach ($batches as $batch) {
                    $values = [];
                    foreach ($batch as $row) {
                        $rowValues = [];
                        foreach ((array) $row as $value) {
                            if (is_null($value)) {
                                $rowValues[] = 'NULL';
                            } else {
                                $rowValues[] = "'" . addslashes($value) . "'";
                            }
                        }
                        $values[] = '(' . implode(', ', $rowValues) . ')';
                    }
                    $sql .= "INSERT INTO `{$tableName}` ({$columnList}) VALUES\n" . implode(",\n", $values) . ";\n";
                }
                $sql .= "\n";
            }
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        File::put($destination, $sql);

        return response()->download($destination, $filename);
    }

    /**
     * Find mysqldump executable
     */
    protected function findMysqldump()
    {
        if (!$this->isExecEnabled()) {
            return null;
        }

        $paths = [
            'mysqldump', // System PATH
            '/usr/bin/mysqldump',
            '/usr/local/bin/mysqldump',
            'C:\\xampp\\mysql\\bin\\mysqldump.exe',
            'C:\\wamp64\\bin\\mysql\\mysql8.0.31\\bin\\mysqldump.exe',
        ];

        foreach ($paths as $path) {
            if (strtoupper(substr(PHP_OS, 0, 3)) === 'WIN') {
                exec("where " . escapeshellarg(basename($path)) . " 2>NUL", $output, $code);
            } else {
                exec("which " . escapeshellarg($path) . " 2>/dev/null", $output, $code);
            }
            if ($code === 0) {
                return $path;
            }
        }

        // Try direct execution
        exec("mysqldump --version 2>&1", $output, $code);
        if ($code === 0) return 'mysqldump';

        return null;
    }

    /**
     * Download a backup file
     */
    public function download($filename)
    {
        $filepath = $this->backupPath() . DIRECTORY_SEPARATOR . $filename;

        if (!File::exists($filepath)) {
            return back()->with('error', 'File backup tidak ditemukan!');
        }

        return response()->download($filepath, $filename);
    }

    /**
     * Restore database from a backup
     */
    public function restore($filename)
    {
        $backupFile = $this->backupPath() . DIRECTORY_SEPARATOR . $filename;

        if (!File::exists($backupFile)) {
            return back()->with('error', 'File backup tidak ditemukan!');
        }

        $driver = $this->getDriver();

        // Create a safety backup first
        $safetyTimestamp = Carbon::now()->format('Y-m-d_H-i-s');
        try {
            if ($driver === 'sqlite') {
                $safetyName = "before_restore_{$safetyTimestamp}.sqlite";
                $safetyPath = $this->backupPath() . DIRECTORY_SEPARATOR . $safetyName;
                $dbFile = $this->sqlitePath();
                if (File::exists($dbFile)) {
                    File::copy($dbFile, $safetyPath);
                }
                // Restore: replace database file
                File::copy($backupFile, $dbFile);
            } else {
                // MySQL: safety backup then restore from .sql file
                $safetyName = "before_restore_{$safetyTimestamp}.sql";
                $safetyDest = $this->backupPath() . DIRECTORY_SEPARATOR . $safetyName;
                $this->backupMysqlPhp($safetyDest, $safetyName);

                // Restore from SQL file
                $this->restoreMysql($backupFile);
            }

            return back()->with('success', 'Database berhasil di-restore dari: ' . $filename . '. Backup keamanan tersimpan sebagai: ' . $safetyName);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal melakukan restore: ' . $e->getMessage());
        }
    }

    /**
     * Restore MySQL from SQL file
     */
    protected function restoreMysql($sqlFile)
    {
        $sql = File::get($sqlFile);

        // Split by semicolon and execute each statement
        DB::unprepared($sql);
    }

    /**
     * Restore database from uploaded file
     */
    public function upload(Request $request)
    {
        $request->validate([
            'backup_file' => 'required|file|max:51200', // max 50MB
        ]);

        $file = $request->file('backup_file');
        $ext = strtolower($file->getClientOriginalExtension());
        $driver = $this->getDriver();

        // Validate file extension matches driver
        if ($driver === 'sqlite' && !in_array($ext, ['sqlite', 'db', 'sqlite3'])) {
            return back()->with('error', 'Database saat ini SQLite. Format file harus .sqlite, .db, atau .sqlite3');
        }
        if ($driver === 'mysql' && $ext !== 'sql') {
            return back()->with('error', 'Database saat ini MySQL. Format file harus .sql');
        }

        $safetyTimestamp = Carbon::now()->format('Y-m-d_H-i-s');

        try {
            if ($driver === 'sqlite') {
                $safetyName = "before_upload_restore_{$safetyTimestamp}.sqlite";
                $safetyPath = $this->backupPath() . DIRECTORY_SEPARATOR . $safetyName;
                $dbFile = $this->sqlitePath();
                if (File::exists($dbFile)) {
                    File::copy($dbFile, $safetyPath);
                }
                $file->move(database_path(), 'database.sqlite');
            } else {
                $safetyName = "before_upload_restore_{$safetyTimestamp}.sql";
                $safetyDest = $this->backupPath() . DIRECTORY_SEPARATOR . $safetyName;
                $this->backupMysqlPhp($safetyDest, $safetyName);

                // Save uploaded file temporarily then restore
                $tmpPath = $this->backupPath() . DIRECTORY_SEPARATOR . 'upload_temp.sql';
                $file->move($this->backupPath(), 'upload_temp.sql');
                $this->restoreMysql($tmpPath);
                File::delete($tmpPath);
            }

            return back()->with('success', 'Database berhasil di-restore dari file upload. Backup keamanan tersimpan sebagai: ' . $safetyName);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal melakukan restore dari upload: ' . $e->getMessage());
        }
    }

    /**
     * Delete a backup file
     */
    public function destroy($filename)
    {
        $filepath = $this->backupPath() . DIRECTORY_SEPARATOR . $filename;

        if (!File::exists($filepath)) {
            return back()->with('error', 'File backup tidak ditemukan!');
        }

        try {
            File::delete($filepath);
            return back()->with('success', 'Backup berhasil dihapus: ' . $filename);
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal menghapus backup: ' . $e->getMessage());
        }
    }

    /**
     * Get list of all backup files
     */
    protected function getBackupList()
    {
        $path = $this->backupPath();
        $files = File::files($path);

        $backups = [];
        foreach ($files as $file) {
            $filename = $file->getFilename();
            $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
            if (in_array($ext, ['sqlite', 'sql', 'db', 'sqlite3'])) {
                $backups[] = [
                    'filename' => $filename,
                    'type' => in_array($ext, ['sqlite', 'db', 'sqlite3']) ? 'SQLite' : 'MySQL',
                    'size' => $file->getSize(),
                    'size_formatted' => $this->formatBytes($file->getSize()),
                    'created_at' => Carbon::createFromTimestamp($file->getMTime()),
                    'created_at_formatted' => Carbon::createFromTimestamp($file->getMTime())->format('d/m/Y H:i:s'),
                ];
            }
        }

        // Sort by newest first
        usort($backups, function ($a, $b) {
            return $b['created_at']->timestamp - $a['created_at']->timestamp;
        });

        return $backups;
    }

    /**
     * Format bytes to human readable
     */
    protected function formatBytes($bytes, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $bytes = max($bytes, 0);
        $pow = floor(($bytes ? log($bytes) : 0) / log(1024));
        $pow = min($pow, count($units) - 1);
        $bytes /= pow(1024, $pow);
        return round($bytes, $precision) . ' ' . $units[$pow];
    }
}
