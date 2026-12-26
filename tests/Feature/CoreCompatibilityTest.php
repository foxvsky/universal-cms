<?php

use App\Cms\Storage\{StorageConnectionTester, StorageProfileResolver};
use App\Models\StorageProfile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

it('CORE-F09: doctor reports cms version and module status', function () {
    $this->artisan('cms:doctor')
        ->expectsOutputToContain('CMS ')
        ->expectsOutputToContain('Modules:')
        ->expectsOutputToContain('Media disk:')
        ->assertExitCode(0);
});

it('CORE-AC04: storage adapter wiring is distinguishable and testable with fake disk', function () {
    $local = StorageProfile::create([
        'key' => 'local-main',
        'driver' => 'local',
        'config_json' => ['root' => storage_path('app/private')],
        'encrypted_credentials' => [],
        'active' => true,
        'assigned_module' => 'media',
    ]);
    $s3 = StorageProfile::create([
        'key' => 's3-main',
        'driver' => 's3',
        'config_json' => ['bucket' => 'demo-bucket', 'region' => 'ap-southeast-1'],
        'encrypted_credentials' => ['key' => 'k', 'secret' => 's'],
        'active' => true,
        'assigned_module' => 'backup',
    ]);

    $resolver = app(StorageProfileResolver::class);
    $localConfig = $resolver->diskConfig($local);
    $s3Config = $resolver->diskConfig($s3);

    expect($localConfig['driver'])->toBe('local')
        ->and($s3Config['driver'])->toBe('s3')
        ->and($resolver->diskName($local))->not->toBe($resolver->diskName($s3));

    // Mock/real wiring distinguishable: tester works against a fake disk without real S3.
    Storage::fake('local');
    $ok = app(StorageConnectionTester::class)->test(Storage::disk('local'));
    expect($ok)->toBeTrue();
});
