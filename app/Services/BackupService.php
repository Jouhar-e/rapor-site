<?php

namespace App\Services;

use App\Models\BackupHistory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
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
        $connection = DB::connection();
        $driver = $connection->getDriverName();
        $pdo = $connection->getPdo();

        Storage::disk($this->disk)->makeDirectory('backups');
        $fullPath = Storage::disk($this->disk)->path($filePath);
        $handle = fopen($fullPath, 'wb');

        if ($handle === false) {
            throw new \RuntimeException('Failed to open backup file for writing.');
        }

        try {
            fwrite($handle, "-- Database Backup: {$database}\n");
            fwrite($handle, '-- Generated: '.now()."\n\n");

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

                fwrite($handle, "\n-- Table structure for `{$tableName}`\n");
                fwrite($handle, $createStatement.";\n\n");

                $tableColumns = Schema::getColumnListing($tableName);
                if ($tableColumns === []) {
                    continue;
                }

                $orderColumn = in_array('id', $tableColumns, true) ? 'id' : $tableColumns[0];

                DB::table($tableName)
                    ->orderBy($orderColumn)
                    ->chunk(500, function ($rows) use ($handle, $tableName, $pdo): void {
                        foreach ($rows as $row) {
                            $rowArray = (array) $row;
                            $columns = array_keys($rowArray);
                            $values = array_map(
                                fn ($value): string => is_null($value) ? 'NULL' : $pdo->quote((string) $value),
                                array_values($rowArray)
                            );
                            fwrite(
                                $handle,
                                "INSERT INTO `{$tableName}` (`".implode('`, `', $columns).'`) VALUES ('.implode(', ', $values).");\n"
                            );
                        }
                    });
            }
        } finally {
            fclose($handle);
        }

        $this->backupHistory
            ->where('filename', $filename)
            ->where('type', 'database')
            ->update([
                'file_size' => filesize($fullPath) ?: 0,
                'status' => 'completed',
                'completed_at' => now(),
            ]);

        return $fullPath;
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
