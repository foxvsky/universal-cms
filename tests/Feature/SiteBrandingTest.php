<?php

use App\Cms\Appearance\SiteBranding;
use App\Cms\Core\Settings;
use App\Filament\Pages\ManageSettings;
use App\Models\Media;
use App\Models\Setting;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function brandingMedia(string $name, bool $private = false): Media
{
    $uuid = (string) Str::uuid();

    return Media::create([
        'uuid' => $uuid, 'name' => $name, 'alt' => 'Accessible '.$name, 'disk' => 'local',
        'path' => "media/{$uuid}/v1/original.png", 'mime' => 'image/png', 'width' => 180,
        'height' => 60, 'size' => 100, 'sha256' => hash('sha256', $name), 'version' => 1,
        'is_private' => $private, 'status' => 'active',
    ]);
}

function brandingAdmin(): User
{
    return User::create(['name' => 'Brand Admin', 'email' => 'brand-admin@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

it('saves, replaces and removes public branding through grouped settings with versioned media URLs', function (): void {
    $admin = brandingAdmin();
    $first = brandingMedia('logo-one.png');
    $dark = brandingMedia('logo-dark.png');
    $favicon = brandingMedia('favicon.png');
    $second = brandingMedia('logo-two.png');
    $settings = Livewire::actingAs($admin)->test(ManageSettings::class);
    $base = [
        'site' => ['name' => 'Brand Site', 'description' => '', 'hotline' => '', 'footer' => 'Brand Site', 'cta_label' => '', 'cta_path' => '', 'home' => ['eyebrow' => '']],
        'url' => ['product' => '/san-pham/{slug}', 'post' => '/tin-tuc/{slug}', 'page' => '/{slug}'],
        'media' => ['cdn_url' => ''],
        'theme' => ['primary' => '#0f766e', 'secondary' => '#f59e0b', 'radius' => '16'],
    ];

    $settings->fillForm([...$base, 'site' => [...$base['site'], 'logo_media_id' => $first->id, 'logo_dark_media_id' => $dark->id, 'favicon_media_id' => $favicon->id]])
        ->call('save')->assertHasNoErrors();
    $branding = app(SiteBranding::class)->resolve();
    expect($branding['logo'])->toContain($first->uuid)
        ->and($branding['dark_logo'])->toContain($dark->uuid)
        ->and($branding['favicon'])->toContain($favicon->uuid)
        ->and($branding['alt'])->toBe('Brand Site');
    $oldLogoUrl = $branding['logo'];
    $first->update(['version' => 2, 'path' => "media/{$first->uuid}/v2/original.png"]);
    $versionedLogoUrl = app(SiteBranding::class)->resolve()['logo'];
    expect($versionedLogoUrl)->not->toBe($oldLogoUrl);
    expect($versionedLogoUrl)->toContain('v=2');
    $this->get('/')->assertOk()->assertSee($first->uuid)->assertSee('alt="Brand Site"', false);
    auth()->logout();
    $this->flushSession();
    $this->get('/admin/login')->assertOk()->assertSee($first->uuid)->assertSee('Brand Site');

    Settings::update('site.logo_media_id', (string) $second->id, (int) Setting::where('key', 'site.logo_media_id')->value('version'));
    Settings::update('site.logo_dark_media_id', '', (int) Setting::where('key', 'site.logo_dark_media_id')->value('version'));
    Settings::update('site.favicon_media_id', '', (int) Setting::where('key', 'site.favicon_media_id')->value('version'));
    expect(Settings::get('site.logo_media_id'))->toBe((string) $second->id);
    $branding = app(SiteBranding::class)->resolve();
    expect($branding['logo'])->toContain($second->uuid)
        ->and($branding['dark_logo'])->toBeNull()
        ->and($branding['favicon'])->toContain('/favicon.svg');

    Settings::update('site.logo_media_id', '', (int) Setting::where('key', 'site.logo_media_id')->value('version'));
    expect(app(SiteBranding::class)->resolve()['logo'])->toBeNull()
        ->and(app(SiteBranding::class)->resolve()['favicon'])->toContain('/favicon.svg');

    $this->get('/')->assertOk()->assertSee('Brand Site')->assertSee('/favicon.svg');
});

it('rejects private or unsupported media and never exposes its URL', function (): void {
    $private = brandingMedia('private.png', true);
    expect(fn () => Settings::validate(['key' => 'site.logo_media_id', 'value' => (string) $private->id]))->toThrow(ValidationException::class);

    $unsupported = brandingMedia('vector.svg');
    $unsupported->update(['mime' => 'image/svg+xml']);
    expect(fn () => Settings::validate(['key' => 'site.favicon_media_id', 'value' => (string) $unsupported->id]))->toThrow(ValidationException::class);

    Setting::updateOrCreate(['key' => 'site.logo_media_id'], ['value' => (string) $private->id]);
    expect(app(SiteBranding::class)->resolve()['logo'])->toBeNull();
});

it('shares branding with project theme views and preserves text fallback', function (): void {
    Setting::updateOrCreate(['key' => 'site.name'], ['value' => 'Theme Brand']);
    $branding = app(SiteBranding::class)->resolve();
    expect($branding['logo'])->toBeNull()->and($branding['name'])->toBe('Theme Brand');

    $root = base_path('resources/themes/branding-test');
    mkdir($root, 0775, true);
    file_put_contents($root.'/home.blade.php', '<header>{{ $siteBranding["name"] }}|{{ $siteBranding["favicon"] }}</header>');
    app('view')->addNamespace('theme', $root);
    config(['project.theme' => 'branding-test']);

    $this->get('/')->assertOk()->assertSee('Theme Brand')->assertSee('/favicon.svg');

    File::deleteDirectory($root);
    config(['project.theme' => 'default']);
});

it('keeps branding settings behind the existing settings authorization', function (): void {
    $editor = User::create(['name' => 'Editor', 'email' => 'brand-editor@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'editor', 'active' => true]);
    $this->actingAs($editor)->get('/admin/settings/configure')->assertForbidden();
});
