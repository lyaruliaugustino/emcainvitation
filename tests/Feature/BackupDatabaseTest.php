<?php

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->existingBackups = File::glob(storage_path('app/backups/*'));
});

afterEach(function () {
    File::delete(array_diff(File::glob(storage_path('app/backups/*')), $this->existingBackups));
});

test('the database backup command writes a sql file and removes it after two weeks', function () {
    $directory = storage_path('app/backups');
    File::ensureDirectoryExists($directory);
    $stale = $directory.'/database-20000101-000000.sql';
    File::put($stale, '-- stale');
    touch($stale, now()->subDays(15)->getTimestamp());

    $this->artisan('backup:database')->assertSuccessful();

    expect(File::exists($stale))->toBeFalse();

    $fresh = collect(File::files($directory))
        ->filter(fn (SplFileInfo $file): bool => str_starts_with($file->getFilename(), 'database-') && $file->getFilename() !== 'database-20000101-000000.sql');

    expect($fresh)->not->toBeEmpty()
        ->and(File::get($fresh->first()->getPathname()))->toContain('INSERT INTO');

    $fresh->each(fn (SplFileInfo $file) => File::delete($file->getPathname()));
});

test('uploaded files are backed up and copied to the second disk', function () {
    Storage::fake('backup_copy');
    config(['emca.backup.copy_disk' => 'backup_copy']);
    Storage::disk('public')->put('card-backgrounds/harusi.jpg', 'photo-bytes');
    Storage::disk('backup_copy')->put('database-20000101-000000.sql', '-- stale');

    $this->artisan('backup:database')->assertSuccessful();

    $copies = collect(Storage::disk('backup_copy')->files());
    $archive = $copies->first(fn (string $file): bool => str_starts_with($file, 'uploads-'));
    $zip = new ZipArchive;
    $zip->open(Storage::disk('backup_copy')->path($archive));

    expect($copies)->toHaveCount(2)->not->toContain('database-20000101-000000.sql')
        ->and($zip->getFromName('card-backgrounds/harusi.jpg'))->toBe('photo-bytes');

    $zip->close();
});

test('the backup command fails when the second copy cannot be written', function () {
    config(['emca.backup.copy_disk' => 'no-such-disk']);

    $this->artisan('backup:database')->assertFailed();
});

test('the public demo form stops accepting requests after six in a minute', function () {
    $payload = [
        'name' => 'Neema Ally',
        'email' => 'neema@example.com',
        'phone' => '0712345678',
    ];

    foreach (range(1, 6) as $attempt) {
        $this->post(route('demos.store'), $payload)->assertRedirect();
    }

    $this->post(route('demos.store'), $payload)->assertStatus(429);
});
