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
