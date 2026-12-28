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

it('renders grouped settings screens only for users with settings access', function () {
    $admin = \App\Models\User::create(['name'=>'Settings Admin','email'=>'settings-admin@example.test','password'=>'FixtureOnly_123!','role'=>'super_admin','active'=>true]);
    $editor = \App\Models\User::create(['name'=>'SEO','email'=>'settings-seo@example.test','password'=>'FixtureOnly_123!','role'=>'seo','active'=>true]);
    $this->actingAs($admin)->get('/admin/settings/configure')->assertOk()->assertSee('Thông tin website')->assertSee('Logo website')->assertSee('Logo nền tối')->assertSee('Biểu tượng favicon')->assertSee('600 × 180 px')->assertSee('512 × 512 px')->assertSee('Xem trước đầu trang sáng')->assertSee('Xem trước đầu trang nền tối')->assertSee('Xem trước thẻ trình duyệt')->assertSee('Chọn Logo website')->assertSee('Chọn Biểu tượng favicon')->assertSee('Đường dẫn nội dung')->assertSee('URL CDN HTTPS');
    $this->flushSession();
    $this->actingAs($editor)->get('/admin/settings/configure')->assertForbidden();
});

it('saves grouped settings through the existing validator and versioned service', function () {
    $admin = \App\Models\User::create(['name'=>'Settings Admin','email'=>'settings-save@example.test','password'=>'FixtureOnly_123!','role'=>'super_admin','active'=>true]);
    Setting::create(['key'=>'site.name','value'=>'Before','version'=>0]);

    \Livewire\Livewire::actingAs($admin)->test(\App\Filament\Pages\ManageSettings::class)
        ->fillForm([
            'site'=>['name'=>'After','description'=>'','hotline'=>'','footer'=>'Universal CMS','cta_label'=>'','cta_path'=>'','home'=>['eyebrow'=>'']],
            'url'=>['product'=>'/san-pham/{slug}','post'=>'/tin-tuc/{slug}','page'=>'/{slug}'],
            'media'=>['cdn_url'=>''],
            'theme'=>['primary'=>'#0f766e','secondary'=>'#f59e0b','radius'=>'16'],
        ])
        ->call('save')
        ->assertHasNoErrors();

    expect(Settings::get('site.name'))->toBe('After')
        ->and((int)Setting::where('key','site.name')->value('version'))->toBe(1);
});

it('tracks unsaved form edits and clears the state on reset or save', function () {
    $admin = \App\Models\User::create(['name'=>'Settings Admin','email'=>'settings-dirty@example.test','password'=>'FixtureOnly_123!','role'=>'super_admin','active'=>true]);
    Setting::create(['key'=>'site.name','value'=>'Saved name','version'=>0]);

    $form = \Livewire\Livewire::actingAs($admin)->test(\App\Filament\Pages\ManageSettings::class)
        ->assertSet('hasUnsavedChanges', false)
        ->set('data.site.name', 'Draft name')
        ->assertSet('hasUnsavedChanges', true)
        ->call('resetUnsavedChanges')
        ->assertSet('hasUnsavedChanges', false)
        ->set('data.site.name', 'Saved name')
        ->set('data.site.description', '')
        ->set('data.site.hotline', '')
        ->set('data.site.footer', '')
        ->set('data.site.home.eyebrow', '')
        ->set('data.site.cta_label', '')
        ->set('data.site.cta_path', '')
        ->set('data.url.product', '/san-pham/{slug}')
        ->set('data.url.post', '/tin-tuc/{slug}')
        ->set('data.url.page', '/{slug}')
        ->set('data.media.cdn_url', '')
        ->set('data.theme.primary', '#0f766e')
        ->set('data.theme.secondary', '#f59e0b')
        ->set('data.theme.radius', '16')
        ->call('save')
        ->assertSet('hasUnsavedChanges', false);

    expect($form->get('hasUnsavedChanges'))->toBeFalse();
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

it('requires explicit URL dry-run/apply for canonical route pattern changes', function () {
    Setting::updateOrCreate(['key'=>'url.post'],['value'=>'/tin-tuc/{slug}']);
    expect(fn()=>Settings::update('url.post','/blog/{slug}'))->toThrow(ValidationException::class)
        ->and(fn()=>Settings::update('url.page_hierarchical','1'))->toThrow(ValidationException::class)
        ->and(fn()=>Settings::importSafe(['url.post'=>'/blog/{slug}']))->toThrow(ValidationException::class)
        ->and(fn()=>Settings::importSafe(['url.taxonomy_hierarchical'=>'1']))->toThrow(ValidationException::class)
        ->and(fn()=>Settings::reset('url.post'))->toThrow(RuntimeException::class);
    expect(Settings::get('url.post'))->toBe('/tin-tuc/{slug}');
});
