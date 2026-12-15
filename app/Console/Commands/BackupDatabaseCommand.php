<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;

class BackupDatabaseCommand extends Command
{
    protected $signature = 'hotel:backup-database {--keep=14 : Number of daily backups to retain}';

    protected $description = 'Create a database dump under storage/app/backups and prune old copies';

    public function handle(): int
    {
        $connection = config('database.default');
        $config = config("database.connections.{$connection}");
        $driver = $config['driver'] ?? null;

        $dir = storage_path('app/backups');
        File::ensureDirectoryExists($dir);

        $stamp = now()->format('Y-m-d_His');

        if ($driver === 'sqlite') {
            $database = $config['database'] ?? database_path('database.sqlite');
            if (! is_string($database) || ! File::exists($database)) {
                $this->error('SQLite database file not found.');

                return self::FAILURE;
            }
            $path = $dir.DIRECTORY_SEPARATOR."hotel_{$connection}_{$stamp}.sqlite";
            File::copy($database, $path);
        } elseif (in_array($driver, ['mysql', 'mariadb'], true)) {
            $path = $dir.DIRECTORY_SEPARATOR."hotel_{$connection}_{$stamp}.sql";
            $mysqldump = $this->findMysqlDump();
            if ($mysqldump !== null) {
                $ok = $this->dumpWithMysqlDump($mysqldump, $config, $path);
                if (! $ok) {
                    return self::FAILURE;
                }
            } else {
                $this->warn('mysqldump not found; using PHP SQL export fallback.');
                File::put($path, $this->dumpWithPhp($connection));
            }
        } else {
            $this->error("Unsupported database driver [{$driver}] for hotel:backup-database.");

            return self::FAILURE;
        }

        $this->info('Backup written: '.$path);
        $this->prune($dir, max(1, (int) $this->option('keep')));

        try {
            app(\App\Services\PlatformSettingsService::class)->markBackupRun([
                'status' => 'success',
                'path' => $path,
            ]);
        } catch (\Throwable) {
            //
        }

        return self::SUCCESS;
    }

    /** @param  array<string, mixed>  $config */
    private function dumpWithMysqlDump(string $mysqldump, array $config, string $path): bool
    {
        $process = new Process([
            $mysqldump,
            '--host='.($config['host'] ?? '127.0.0.1'),
            '--port='.(string) ($config['port'] ?? 3306),
            '--user='.($config['username'] ?? ''),
            '--password='.($config['password'] ?? ''),
            '--single-transaction',
            '--routines',
            '--triggers',
            '--result-file='.$path,
            $config['database'] ?? '',
        ]);
        $process->setTimeout(600);
        $process->run();

        if (! $process->isSuccessful()) {
            $this->error('mysqldump failed: '.$process->getErrorOutput());

            return false;
        }

        return true;
    }

    private function dumpWithPhp(string $connection): string
    {
        $db = DB::connection($connection);
        $database = (string) $db->getDatabaseName();
        $tables = $db->select('SHOW FULL TABLES WHERE Table_type = ?', ['BASE TABLE']);
        $key = 'Tables_in_'.$database;

        $sql = "-- Hotel SaaS backup\n-- Generated: ".now()->toDateTimeString()."\n\nSET FOREIGN_KEY_CHECKS=0;\n\n";

        foreach ($tables as $tableRow) {
            $table = (string) ($tableRow->{$key} ?? reset($tableRow));
            if ($table === '') {
                continue;
            }

            $create = $db->selectOne("SHOW CREATE TABLE `{$table}`");
            $createSql = $create->{'Create Table'} ?? null;
            if (! is_string($createSql) || $createSql === '') {
                continue;
            }

            $sql .= "DROP TABLE IF EXISTS `{$table}`;\n{$createSql};\n\n";

            $rows = $db->table($table)->get();
            foreach ($rows as $row) {
                $values = [];
                foreach ((array) $row as $value) {
                    if ($value === null) {
                        $values[] = 'NULL';
                    } elseif (is_numeric($value) && ! is_string($value)) {
                        $values[] = (string) $value;
                    } else {
                        $values[] = $db->getPdo()->quote((string) $value);
                    }
                }
                $sql .= 'INSERT INTO `'.$table.'` VALUES ('.implode(',', $values).");\n";
            }
            $sql .= "\n";
        }

        $sql .= "SET FOREIGN_KEY_CHECKS=1;\n";

        return $sql;
    }

    private function findMysqlDump(): ?string
    {
        $candidates = [
            env('MYSQLDUMP_PATH'),
            'C:\\Program Files\\MySQL\\MySQL Server 8.4\\bin\\mysqldump.exe',
            'C:\\Program Files\\MySQL\\MySQL Server 8.0\\bin\\mysqldump.exe',
            'C:\\Program Files\\MariaDB 11.4\\bin\\mysqldump.exe',
        ];

        foreach ($candidates as $candidate) {
            if (is_string($candidate) && $candidate !== '' && File::exists($candidate)) {
                return $candidate;
            }
        }

        foreach (['mysqldump', 'mysqldump.exe'] as $binary) {
            $process = Process::fromShellCommandline(
                PHP_OS_FAMILY === 'Windows' ? "where {$binary}" : "command -v {$binary}"
            );
            $process->run();
            if ($process->isSuccessful()) {
                $line = trim(explode("\n", str_replace("\r", '', $process->getOutput()))[0] ?? '');
                if ($line !== '') {
                    return $line;
                }
            }
        }

        return null;
    }

    private function prune(string $dir, int $keep): void
    {
        $files = collect(File::files($dir))
            ->filter(fn ($file) => preg_match('/^hotel_.*\.(sql|sqlite)$/', $file->getFilename()))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->values();

        foreach ($files->slice($keep) as $old) {
            File::delete($old->getPathname());
            $this->line('Pruned '.$old->getFilename());
        }
    }
}
