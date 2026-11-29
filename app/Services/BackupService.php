<?php

namespace App\Services;

use App\Models\BackupHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class BackupService
{
    protected string $disk;

    public function __construct(
        protected BackupHistory $backupHistory,
    ) {
        $this->disk = config('backup.disk', 'local');
    }

    public function backupDatabase(): string
    {
        $filename = 'backup-db-'.now()->format('Y-m-d-H-i-s').'.sql';
        $filePath = "backups/{$filename}";

        $this->backupHistory->create([
            'filename' => $filename,
            'type' => 'database',
            'status' => 'running',
            'started_at' => now(),
        ]);

        $database = config('database.connections.mysql.database');
        $driver = DB::connection()->getDriverName();

        $sqlContent = "-- Database Backup: {$database}\n";
        $sqlContent .= '-- Generated: '.now()."\n\n";

        $tables = $driver === 'sqlite'
            ? collect(DB::select("SELECT name FROM sqlite_master WHERE type = 'table' AND name NOT LIKE 'sqlite_%'"))
                ->map(fn ($table) => $table->name)
                ->all()
            : collect(DB::select('SHOW TABLES'))
                ->map(fn ($table) => $table->{"Tables_in_{$database}"})
                ->all();

        foreach ($tables as $tableName) {
            $createStatement = $driver === 'sqlite'
                ? (DB::select("SELECT sql FROM sqlite_master WHERE type = 'table' AND name = ?", [$tableName])[0]->sql ?? null)
                : (DB::select("SHOW CREATE TABLE `{$tableName}`")[0]->{'Create Table'} ?? null);

            if (! $createStatement) {
                continue;
            }

            $sqlContent .= "\n-- Table structure for `{$tableName}`\n";
            $sqlContent .= $createStatement.";\n\n";

            $rows = DB::table($tableName)->get();

            foreach ($rows as $row) {
                $columns = array_keys((array) $row);
                $values = array_map(fn ($value) => is_null($value) ? 'NULL' : "'".addslashes($value)."'", array_values((array) $row));
                $sqlContent .= "INSERT INTO `{$tableName}` (`".implode('`, `', $columns).'`) VALUES ('.implode(', ', $values).");\n";
            }
        }

        Storage::disk($this->disk)->put($filePath, $sqlContent);

        $this->backupHistory
            ->where('filename', $filename)
            ->where('type', 'database')
            ->update([
                'file_size' => strlen($sqlContent),
                'status' => 'completed',
                'completed_at' => now(),
            ]);

        return Storage::disk($this->disk)->path($filePath);
    }

    public function backupUploads(): string
    {
        $filename = 'backup-uploads-'.now()->format('Y-m-d-H-i-s').'.zip';
        $filePath = "backups/{$filename}";

        $this->backupHistory->create([
            'filename' => $filename,
            'type' => 'uploads',
            'status' => 'running',
            'started_at' => now(),
        ]);

        $uploadDisk = config('filesystems.default');
        $files = Storage::disk($uploadDisk)->allFiles();

        $zip = new \ZipArchive;
        $zipPath = Storage::disk($this->disk)->path($filePath);

        $zipDir = dirname($zipPath);
        if (! is_dir($zipDir)) {
            mkdir($zipDir, 0755, true);
        }

        if ($zip->open($zipPath, \ZipArchive::CREATE | \ZipArchive::OVERWRITE) !== true) {
            $this->backupHistory
                ->where('filename', $filename)
                ->where('type', 'uploads')
                ->update([
                    'status' => 'failed',
                    'completed_at' => now(),
                    'notes' => 'Failed to create zip archive.',
                ]);

            throw new \RuntimeException('Failed to create backup archive.');
        }

        foreach ($files as $file) {
            $content = Storage::disk($uploadDisk)->get($file);
            if ($content !== null) {
                $zip->addFromString($file, $content);
            }
        }

        $zip->close();

        $this->backupHistory
            ->where('filename', $filename)
            ->where('type', 'uploads')
            ->update([
                'file_size' => filesize($zipPath),
                'status' => 'completed',
                'completed_at' => now(),
            ]);

        return $zipPath;
    }

    public function restore(string $filePath): bool
    {
        if (! file_exists($filePath)) {
            return false;
        }

        $extension = pathinfo($filePath, PATHINFO_EXTENSION);

        if ($extension !== 'sql') {
            return false;
        }

        $sql = file_get_contents($filePath);

        if ($sql === false || trim($sql) === '' || ! preg_match('/(CREATE\s+TABLE|INSERT\s+INTO|ALTER\s+TABLE|DROP\s+TABLE)/i', $sql)) {
            return false;
        }

        // Snapshot pengaman sebelum menimpa data saat ini.
        $this->backupDatabase();

        $sql = preg_replace_callback(
            '/^CREATE TABLE (?:IF NOT EXISTS )?`?(\w+)`?/m',
            function (array $match): string {
                $tableName = $match[1];
                if (in_array($tableName, ['sessions', 'personal_access_tokens', 'cache', 'cache_locks'])) {
                    return $match[0];
                }

                return "DROP TABLE IF EXISTS `{$tableName}`;\n{$match[0]}";
            },
            $sql
        );

        $sql = preg_replace('/^INSERT INTO `(sessions|personal_access_tokens|cache|cache_locks)` VALUES .*/m', '', $sql);

        $isSqlite = DB::connection()->getDriverName() === 'sqlite';

        if (! $isSqlite) {
            DB::statement('SET FOREIGN_KEY_CHECKS=0');
        }

        try {
            DB::connection()->getPdo()->exec($sql);
        } finally {
            if (! $isSqlite) {
                DB::statement('SET FOREIGN_KEY_CHECKS=1');
            }
        }

        return true;
    }
}
