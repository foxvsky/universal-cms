<?php

use App\Cms\Core\Settings;
use App\Models\Setting;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

it('rejects invalid typed setting values', function () {
    expect(fn () => Settings::validate(['key' => 'theme.primary', 'value' => 'red']))->toThrow(ValidationException::class)
        ->and(fn () => Settings::validate(['key' => 'theme.radius', 'value' => '99']))->toThrow(ValidationException::class)
        ->and(fn () => Settings::validate(['key' => 'url.page', 'value' => '/trang']))->toThrow(ValidationException::class)
        ->and(fn () => Settings::validate(['key' => 'media.cdn_url', 'value' => 'http://cdn.example.test']))->toThrow(ValidationException::class);
});

it('rejects env and credential keys outside settings allowlist', function () {
    foreach (['app.key', 'APP_KEY', 'db.password', 'database.password'] as $key) {
        expect(fn () => Settings::validate(['key' => $key, 'value' => 'x']))->toThrow(ValidationException::class);
    }
});

it('accepts valid settings and reads updates immediately', function () {
    expect(Settings::validate(['key' => 'site.name', 'value' => 'Universal CMS']))->toBe(['key' => 'site.name', 'value' => 'Universal CMS']);
    Setting::updateOrCreate(['key' => 'site.name'], ['value' => 'Universal CMS']);
    expect(Settings::get('site.name'))->toBe('Universal CMS');
    Setting::where('key', 'site.name')->update(['value' => 'Renamed']);
    expect(Settings::get('site.name'))->toBe('Renamed');
});

it('SET-F10/AC04: exports only allowlisted non-secret settings', function () {
    Setting::updateOrCreate(['key' => 'site.name'], ['value' => 'Solar']);
    Setting::updateOrCreate(['key' => 'site.description'], ['value' => 'Desc']);
    // simulate a secret-ish key that must never be exported
    Setting::updateOrCreate(['key' => 'mail.password'], ['value' => 'SECRET']);

    $export = Settings::exportSafe();

    expect($export)->toHaveKey('site.name')
        ->and($export)->not->toHaveKey('mail.password')
        ->and($export)->not->toHaveKey('app.key')
        ->and($export)->not->toHaveKey('db.password')
        ->and(array_keys($export))->toBe(Settings::allowedKeys());
});

it('SET-F10: import rejects unknown keys and invalid values, accepts allowlisted payload', function () {
    expect(fn () => Settings::importSafe(['app.key' => 'hack']))->toThrow(ValidationException::class);
    expect(fn () => Settings::importSafe(['theme.primary' => 'red']))->toThrow(ValidationException::class);

    $imported = Settings::importSafe(['site.name' => 'My Site', 'theme.primary' => '#112233']);
    expect($imported)->toContain('site.name', 'theme.primary');
    expect(Settings::get('site.name'))->toBe('My Site');
    expect(Settings::get('theme.primary'))->toBe('#112233');
});

it('SET-F10: settings export/import console commands are safe', function () {
    Setting::updateOrCreate(['key' => 'site.name'], ['value' => 'Exported']);
    $file = storage_path('app/demo/settings-export-test.json');
    @mkdir(dirname($file), 0777, true);

    $this->artisan('cms:settings:export', ['--file' => $file])->assertExitCode(0);
    $json = json_decode(file_get_contents($file), true);
    expect($json)->toHaveKey('site.name')->and($json)->not->toHaveKey('mail.password');

    $json['site.name'] = 'Imported Name';
    file_put_contents($file, json_encode($json));
    $this->artisan('cms:settings:import', ['file' => $file])->assertExitCode(0);
    expect(Settings::get('site.name'))->toBe('Imported Name');

    $json['secret.key'] = 'x';
    file_put_contents($file, json_encode($json));
    $this->artisan('cms:settings:import', ['file' => $file, '--dry-run' => true])->assertExitCode(1);

    @unlink($file);
});
