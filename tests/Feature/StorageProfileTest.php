<?php
use App\Cms\Media\{MediaManager, MediaUrl};
use App\Cms\Storage\{MediaMigrator, StorageConnectionTester, StorageProfileResolver};
use App\Models\{CdnProfile, Media, Setting, StorageProfile, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{DB, Storage};
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);
afterEach(function () {
    \Illuminate\Support\Facades\File::deleteDirectory(storage_path('app/test-profile-root'));
    \Illuminate\Support\Facades\File::deleteDirectory(storage_path('app/test-archive-root'));
});

function storagePng(): string
{
    $img = imagecreatetruecolor(20, 20);
    ob_start(); imagepng($img); $b = ob_get_clean(); imagedestroy($img);
    return $b;
}
function storageActor(): User
{
    return User::create(['name' => 'Storage Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}
function stageFor(User $u, string $name, string $bytes): string
{
    Storage::disk('local')->put("staged/{$u->id}/{$name}", $bytes);
    return "staged/{$u->id}/{$name}";
}
function localProfile(string $key, ?string $module = null, ?string $root = null): StorageProfile
{
    return StorageProfile::create([
        'key' => $key, 'driver' => 'local', 'assigned_module' => $module, 'active' => true,
        'config_json' => $root ? ['root' => $root] : null,
        'encrypted_credentials' => ['key' => 'AKIA-SECRET-KEY', 'secret' => 'super-secret-value'],
    ]);
}

it('encrypts credentials at rest and never exposes them', function () {
    $profile = localProfile('main');
    $raw = (string) DB::table('storage_profiles')->where('key', 'main')->value('encrypted_credentials');
    expect($raw)->not->toContain('super-secret-value')
        ->and($raw)->not->toContain('AKIA-SECRET-KEY')
        ->and($profile->toArray())->not->toHaveKey('encrypted_credentials');
});

it('connection tester probes put/read/delete', function () {
    Storage::fake('local');
    expect(app(StorageConnectionTester::class)->test(Storage::disk('local')))->toBeTrue();
});

it('routes new public uploads to the assigned profile and serves them via its CDN', function () {
    Storage::fake('local');
    $actor = storageActor();
    $root = storage_path('app/test-profile-root');
    $profile = localProfile('cdn-main', 'media', $root);
    CdnProfile::create(['key' => 'cf-main', 'storage_profile_id' => $profile->id, 'driver' => 'custom', 'base_url' => 'https://cdn.example.com', 'active' => true]);

    $media = app(MediaManager::class)->ingest($actor, stageFor($actor, 'a.png', storagePng()), 'a.png', null, false);
    $diskName = app(StorageProfileResolver::class)->diskName($profile);
    expect($media->disk)->toBe($diskName)
        ->and($media->storage_profile_id)->toBe($profile->id)
        ->and(Storage::disk($diskName)->exists($media->path))->toBeTrue()
        ->and(app(MediaUrl::class)->url($media->id))->toBe('https://cdn.example.com/' . $media->path);

    // Changing the CDN base setting reflects on existing media immediately.
    Setting::create(['key' => 'media.cdn_url', 'value' => 'https://static.example.org']);
    expect(app(MediaUrl::class)->url($media->id))->toBe('https://static.example.org/' . $media->path);
});

it('never falls back to a public/CDN URL for private media', function () {
    Storage::fake('local');
    $actor = storageActor();
    $media = app(MediaManager::class)->ingest($actor, stageFor($actor, 'p.png', storagePng()), 'p.png', null, true);
    $url = app(MediaUrl::class);
    expect($url->url($media->id))->toBeNull()
        ->and($url->signedUrl($media))->toContain('/media/' . $media->uuid)
        ->and($url->signedUrl($media))->not->toContain('cdn');
});

it('migrates media between profiles with checksum verification and resume', function () {
    Storage::fake('local');
    $actor = storageActor();
    $manager = app(MediaManager::class);
    $media = $manager->ingest($actor, stageFor($actor, 'm.png', storagePng()), 'm.png', null, false);
    $target = localProfile('archive', null, storage_path('app/test-archive-root'));
    $migrator = app(MediaMigrator::class);
    $targetDisk = Storage::disk(app(StorageProfileResolver::class)->register($target));

    $dry = $migrator->migrate($actor, $media, $target, false);
    expect($dry['copied'])->toContain($media->path)
        ->and($media->fresh()->disk)->toBe('local')
        ->and($targetDisk->exists($media->path))->toBeFalse();

    // Simulate an interrupted earlier run: destination already holds the verified copy.
    $targetDisk->put($media->path, Storage::disk('local')->get($media->path));
    $applied = $migrator->migrate($actor, $media, $target, true);
    expect($applied['skipped'])->toContain($media->path)
        ->and($media->fresh()->storage_profile_id)->toBe($target->id)
        ->and(Storage::disk('local')->exists($media->path))->toBeFalse()
        ->and($targetDisk->exists($media->path))->toBeTrue();
});

it('queues CDN invalidation on replace when a CDN base is configured', function () {
    Storage::fake('local');
    $actor = storageActor();
    Setting::create(['key' => 'media.cdn_url', 'value' => 'https://static.example.org']);
    $manager = app(MediaManager::class);
    $media = $manager->ingest($actor, stageFor($actor, 'r.png', storagePng()), 'r.png', null, false);
    $img = imagecreatetruecolor(24, 18); ob_start(); imagepng($img); $png2 = ob_get_clean(); imagedestroy($img);
    $manager->replace($actor, $media, stageFor($actor, 'r2.png', $png2));
    $log = \App\Models\CdnInvalidationLog::latest('id')->first();
    expect($log)->not->toBeNull()
        ->and($log->state)->toBe('pending')
        ->and(implode(',', $log->paths))->toContain('/v2/');
});

it('reports presigned upload unsupported for local profiles', function () {
    $profile = localProfile('localonly');
    expect(fn () => app(StorageProfileResolver::class)->presignUpload($profile, 'media/x.png', 'image/png'))
        ->toThrow(ValidationException::class);
});
