<?php

namespace App\Console\Commands;

use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use RuntimeException;
use Throwable;
use ZipArchive;

#[Signature('backup:database')]
#[Description('Back up the database and uploaded files, and copy both off this server when a copy disk is set')]
class BackupDatabase extends Command
{
    /**
     * Upload archives hold every file, so only the newest few are kept.
     */
    private const int UploadArchivesKept = 3;

    /**
     * @var list<string>
     */
    private const array SkippedTables = [
        'cache',
        'cache_locks',
        'jobs',
        'job_batches',
        'failed_jobs',
        'sessions',
    ];

    public function handle(): int
    {
        $directory = storage_path('app/backups');
        File::ensureDirectoryExists($directory);

        $path = $directory.'/database-'.now()->format('Ymd-His').'.sql';
        $handle = fopen($path, 'wb');

        if ($handle === false) {
            $this->error('The backup file could not be created.');

            return self::FAILURE;
        }

        $driver = DB::getDriverName();
        fwrite($handle, '-- Jumuika Pass database backup '.now()->toIso8601String().PHP_EOL);
        fwrite($handle, '-- Restore onto an empty database that has already been migrated.'.PHP_EOL);

        if ($driver === 'mysql') {
            fwrite($handle, 'SET FOREIGN_KEY_CHECKS=0;'.PHP_EOL);
        }

        foreach ($this->tables() as $table) {
            $this->writeTable($handle, $table);
        }

        if ($driver === 'mysql') {
            fwrite($handle, 'SET FOREIGN_KEY_CHECKS=1;'.PHP_EOL);
        }

        fclose($handle);
        $this->info($path);

        $uploads = $this->archiveUploads($directory);

        if ($uploads === false) {
            Log::error('backup.uploads_failed');
            $this->error('The uploaded files could not be backed up.');

            return self::FAILURE;
        }

        $this->prune($directory);

        return $this->copyOffServer(array_filter([$path, $uploads])) ? self::SUCCESS : self::FAILURE;
    }

    /**
     * Zip the public uploads. Returns null when there is nothing to back up and false when it fails.
     */
    private function archiveUploads(string $directory): string|false|null
    {
        $disk = Storage::disk('public');
        $files = array_filter($disk->allFiles(), fn (string $file): bool => basename($file) !== '.gitignore');

        if ($files === []) {
            return null;
        }

        $path = $directory.'/uploads-'.now()->format('Ymd-His').'.zip';
        $zip = new ZipArchive;

        if ($zip->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE) !== true) {
            return false;
        }

        foreach ($files as $file) {
            if (! $zip->addFile($disk->path($file), $file)) {
                $zip->close();
                File::delete($path);

                return false;
            }
        }

        if (! $zip->close()) {
            return false;
        }

        $this->info($path);

        return $path;
    }

    /**
     * A backup on the same server is lost with that server, so copy it to the configured disk.
     *
     * @param  array<int, string>  $paths
     */
    private function copyOffServer(array $paths): bool
    {
        $name = (string) config('emca.backup.copy_disk');

        if ($name === '') {
            $this->warn('No copy was made outside this server. Set BACKUP_COPY_DISK to keep one.');

            return true;
        }

        try {
            $disk = Storage::disk($name);

            foreach ($paths as $path) {
                $stream = fopen($path, 'rb');
                $copied = $stream !== false && $disk->writeStream(basename($path), $stream);

                if (is_resource($stream)) {
                    fclose($stream);
                }

                if (! $copied || $disk->size(basename($path)) !== filesize($path)) {
                    throw new RuntimeException('The copy of '.basename($path).' is missing or incomplete.');
                }
            }

            $this->pruneCopies($disk);
        } catch (Throwable $exception) {
            Log::error('backup.copy_failed', ['disk' => $name, 'reason' => $exception->getMessage()]);
            $this->error('The backup was saved here, but the copy failed: '.$exception->getMessage());

            return false;
        }

        $this->info('Copied to the '.$name.' disk.');

        return true;
    }

    private function pruneCopies(Filesystem $disk): void
    {
        $files = collect($disk->files());
        $cutoff = 'database-'.now()->subDays(14)->format('Ymd-His').'.sql';

        $disk->delete([
            ...$files->filter(fn (string $file): bool => preg_match('/^database-\d{8}-\d{6}\.sql$/', $file) === 1 && $file < $cutoff),
            ...$files->filter(fn (string $file): bool => preg_match('/^uploads-\d{8}-\d{6}\.zip$/', $file) === 1)->sortDesc()->slice(self::UploadArchivesKept),
        ]);
    }

    /**
     * @return list<string>
     */
    private function tables(): array
    {
        $names = [];

        foreach (Schema::getTables() as $table) {
            $name = is_array($table) ? (string) ($table['name'] ?? '') : (string) $table;

            if ($name === '' || str_starts_with($name, 'sqlite_') || in_array($name, self::SkippedTables, true)) {
                continue;
            }

            $names[] = $name;
        }

        return $names;
    }

    /**
     * @param  resource  $handle
     */
    private function writeTable($handle, string $table): void
    {
        $columns = array_map(
            fn (array $column): string => (string) $column['name'],
            Schema::getColumns($table),
        );

        if ($columns === []) {
            return;
        }

        $grammar = DB::getQueryGrammar();
        $wrappedTable = $grammar->wrapTable($table);
        $wrappedColumns = implode(', ', array_map(fn (string $column): string => $grammar->wrap($column), $columns));
        $query = DB::table($table)->select($columns);

        if (in_array('id', $columns, true)) {
            $query->orderBy('id');
        }

        foreach ($query->cursor() as $row) {
            $values = array_map(
                fn (string $column): string => $this->sqlValue($row->{$column} ?? null),
                $columns,
            );

            fwrite($handle, "INSERT INTO {$wrappedTable} ({$wrappedColumns}) VALUES (".implode(', ', $values).');'.PHP_EOL);
        }
    }

    private function sqlValue(mixed $value): string
    {
        if ($value === null) {
            return 'NULL';
        }

        if (is_bool($value)) {
            return $value ? '1' : '0';
        }

        if (is_int($value)) {
            return (string) $value;
        }

        if (is_float($value)) {
            return (string) $value;
        }

        return (string) DB::getPdo()->quote((string) $value);
    }

    private function prune(string $directory): void
    {
        $cutoff = now()->subDays(14)->getTimestamp();

        foreach (File::files($directory) as $file) {
            if ($file->getExtension() === 'sql' && $file->getMTime() < $cutoff) {
                File::delete($file->getPathname());
            }
        }

        collect(File::glob($directory.'/uploads-*.zip'))
            ->sortDesc()
            ->slice(self::UploadArchivesKept)
            ->each(fn (string $path) => File::delete($path));
    }
}
