<?php

use App\Cms\Content\ContentService;
use App\Cms\Rendering\ThemeViewResolver;
use App\Models\UrlRoute;
use App\Providers\ProjectExtensionServiceProvider;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

uses(RefreshDatabase::class);

function themeTestAdmin(): User
{
    return User::create(['name' => 'Theme Admin', 'email' => uniqid().'@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

function themeTestRoot(): string
{
    return base_path('resources/themes/native-theme-test');
}

beforeEach(function (): void {
    $root = themeTestRoot();
    if (is_dir($root)) {
        File::deleteDirectory($root);
    }
    config(['project.theme' => 'native-theme-test']);
});

afterEach(function (): void {
    $root = themeTestRoot();
    if (is_dir($root)) {
        File::deleteDirectory($root);
    }
    config(['project.theme' => 'default']);
});

it('resolves each trusted theme view independently and falls back when missing', function (): void {
    $root = themeTestRoot();
    mkdir($root, 0775, true);
    file_put_contents($root.'/home.blade.php', '<h1>Theme home</h1>');
    app('view')->addNamespace('theme', $root);

    $resolver = app(ThemeViewResolver::class);
    expect($resolver->resolve('home'))->toBe('theme::home')
        ->and($resolver->resolve('detail'))->toBe('cms.detail')
        ->and($resolver->resolve('catalog'))->toBe('cms.catalog');

    $this->get('/')->assertOk()->assertSee('Theme home');
});

it('keeps the assigned published homepage on one registry canonical through replacement and slug changes', function (): void {
    $admin = themeTestAdmin();
    $content = app(ContentService::class);
    $draft = $content->saveDraft($admin, 'page', ['title' => 'Draft homepage', 'slug' => 'draft-home', 'layout' => 'boxed', 'body' => '<p>draft secret</p>']);
    expect(DB::table('published_contents')->where('content_id', $draft->id)->exists())->toBeFalse();

    $home = $content->saveDraft($admin, 'page', [
        'title' => 'Assigned home', 'slug' => 'assigned-home', 'layout' => 'boxed',
        'body' => '<h2>Welcome from assigned page</h2>',
        'blocks' => [['type' => 'text', 'data' => ['html' => '<p>Reusable homepage block</p>']]],
    ]);
    $content->publish($admin, $home);
    $content->setHomepage($admin, $home->fresh(), 'vi');

    $root = themeTestRoot();
    mkdir($root, 0775, true);
    file_put_contents($root.'/detail.blade.php', '<html><head>@include("cms.seo", ["seo" => $seo])</head><body><h1>{{ $s["title"] }}</h1><link rel="canonical" href="{{ $seo["canonical"] }}"><main>{!! $body !!}</main></body></html>');
    app('view')->addNamespace('theme', $root);

    $this->get('/')->assertOk()->assertSee('Assigned home')->assertSee('Welcome from assigned page')->assertSee('Reusable homepage block')->assertSee(config('app.url').'/')->assertDontSee(config('app.url').'/assigned-home');
    $this->get('/assigned-home?utm_source=qa')->assertRedirect('/?utm_source=qa');
    expect(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($home->id))->toBe('/')
        ->and(UrlRoute::query()->where('path', '/')->where('canonical', true)->value('target_id'))->toBe($home->id)
        ->and(UrlRoute::query()->where('target_kind', 'content')->where('target_id', $home->id)->where('locale', 'vi')->where('canonical', true)->count())->toBe(1);

    $content->saveDraft($admin, 'page', ['title' => 'Draft edit of home', 'slug' => 'draft-edit-of-home', 'layout' => 'boxed', 'body' => '<p>not published</p>'], $home->fresh(), $home->fresh()->lock_version);

    $replacement = $content->saveDraft($admin, 'page', ['title' => 'Replacement home', 'slug' => 'replacement-home', 'layout' => 'boxed', 'body' => '<p>replacement</p>']);
    $content->publish($admin, $replacement);
    $content->setHomepage($admin, $replacement->fresh(), 'vi');
    expect(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($replacement->id))->toBe('/')
        ->and(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($home->id))->toBe('/assigned-home');
    $this->get('/')->assertOk()->assertSee('Replacement home')->assertSee(config('app.url').'/')->assertDontSee(config('app.url').'/replacement-home');
    $this->get('/replacement-home?campaign=one')->assertRedirect('/?campaign=one');
    $this->get('/assigned-home')->assertOk()->assertSee('Assigned home')->assertSee(config('app.url').'/assigned-home');

    $replacement = $content->saveDraft($admin, 'page', ['title' => 'Replacement home', 'slug' => 'replacement-renamed', 'layout' => 'boxed', 'body' => '<p>replacement</p>'], $replacement->fresh(), $replacement->fresh()->lock_version);
    $content->publish($admin, $replacement->fresh());
    expect(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($replacement->id))->toBe('/');
    $this->get('/replacement-home?ref=old')->assertRedirect('/?ref=old');
    $this->get('/replacement-renamed?ref=current')->assertRedirect('/?ref=current');

    $sitemap = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
    expect(substr_count($sitemap, '<loc>'.config('app.url').'/</loc>'))->toBe(1)
        ->and($sitemap)->not->toContain(config('app.url').'/replacement-home')
        ->and($sitemap)->not->toContain(config('app.url').'/replacement-renamed');
    $this->get('/')->assertDontSee('Draft homepage')->assertDontSee('draft secret');
});

it('assigns homepage canonicals and hreflang independently per locale', function (): void {
    $admin = themeTestAdmin();
    $content = app(ContentService::class);
    $group = (string) \Illuminate\Support\Str::uuid();
    $vi = $content->saveDraft($admin, 'page', ['title' => 'Trang chính', 'slug' => 'trang-chinh', 'layout' => 'boxed', 'body' => '<p>vi</p>', 'locale' => 'vi', 'translation_group' => $group]);
    $en = $content->saveDraft($admin, 'page', ['title' => 'English home', 'slug' => 'english-home', 'layout' => 'boxed', 'body' => '<p>en</p>', 'locale' => 'en', 'translation_group' => $group]);
    $content->publish($admin, $vi);
    $content->publish($admin, $en);
    $content->setHomepage($admin, $vi->fresh(), 'vi');
    $content->setHomepage($admin, $en->fresh(), 'en');

    $this->get('/')->assertOk()->assertSee('Trang chính')->assertSee('hreflang="vi" href="'.config('app.url').'/"', false)->assertSee('hreflang="en" href="'.config('app.url').'/en"', false);
    $this->get('/trang-chinh?source=locale')->assertRedirect('/?source=locale');
    $this->get('/en')->assertOk()->assertSee('English home')->assertSee(config('app.url').'/en')->assertSee('href="/en"', false);
    $this->get('/en/english-home?source=locale')->assertRedirect('/en?source=locale');
    expect(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($vi->id))->toBe('/')
        ->and(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($en->id))->toBe('/en');

    $sitemap = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
    expect(substr_count($sitemap, '<loc>'.config('app.url').'/</loc>'))->toBe(1)
        ->and(substr_count($sitemap, '<loc>'.config('app.url').'/en</loc>'))->toBe(1)
        ->and($sitemap)->toContain('xmlns:xhtml="http://www.w3.org/1999/xhtml"')
        ->and($sitemap)->toContain('hreflang="vi" href="'.config('app.url').'/"')
        ->and($sitemap)->toContain('hreflang="en" href="'.config('app.url').'/en"')
        ->and($sitemap)->not->toContain('/trang-chinh')
        ->and($sitemap)->not->toContain('/english-home');
});

it('backfills existing homepage assignments into UrlRegistry on upgrade', function (): void {
    $admin = themeTestAdmin();
    $content = app(ContentService::class);
    $page = $content->saveDraft($admin, 'page', ['title' => 'Existing assigned home', 'slug' => 'existing-assigned-home', 'layout' => 'boxed', 'body' => '<p>legacy assignment</p>', 'locale' => 'vi']);
    $content->publish($admin, $page);
    DB::table('cms_homepages')->insert(['locale' => 'vi', 'content_id' => $page->id, 'created_at' => now(), 'updated_at' => now()]);

    $migration = require database_path('migrations/2026_12_28_000001_reconcile_homepage_url_registry.php');
    $migration->up();

    expect(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($page->id))->toBe('/');
    $this->get('/existing-assigned-home?utm_campaign=upgrade')->assertRedirect('/?utm_campaign=upgrade');
});

it('keeps locale-root homepages canonical through unrelated URL pattern migrations and replacement', function (): void {
    $admin = themeTestAdmin();
    $content = app(ContentService::class);
    $group = (string) \Illuminate\Support\Str::uuid();
    $vi = $content->saveDraft($admin, 'page', ['title' => 'Migration VI home', 'slug' => 'migration-vi-home', 'layout' => 'boxed', 'body' => '<p>vi-home</p>', 'locale' => 'vi', 'translation_group' => $group]);
    $en = $content->saveDraft($admin, 'page', ['title' => 'Migration EN home', 'slug' => 'migration-en-home', 'layout' => 'boxed', 'body' => '<p>en-home</p>', 'locale' => 'en', 'translation_group' => $group]);
    $about = $content->saveDraft($admin, 'page', ['title' => 'About', 'slug' => 'about', 'layout' => 'boxed', 'body' => '<p>about</p>', 'locale' => 'vi']);
    $post = $content->saveDraft($admin, 'post', ['title' => 'Story', 'slug' => 'migration-vi-home', 'layout' => 'boxed', 'body' => '<p>story</p>', 'locale' => 'vi']);
    foreach ([$vi, $en, $about, $post] as $record) $content->publish($admin, $record);
    $content->setHomepage($admin, $vi->fresh(), 'vi');
    $content->setHomepage($admin, $en->fresh(), 'en');

    UrlRoute::query()->create([
        'path' => '/ancient-home', 'content_id' => $vi->id, 'target_kind' => 'content', 'target_id' => $vi->id,
        'locale' => 'vi', 'canonical' => false, 'redirect_path' => '/migration-vi-home', 'status_code' => 301,
    ]);
    $migration = app(\App\Cms\Routing\UrlPatternMigration::class);
    $collision = $migration->dryRun(['url.page' => '/pages/{slug}', 'url.post' => '/pages/{slug}']);
    expect($collision['collisions'])->toContain('/pages/migration-vi-home (trùng bí danh homepage)');

    $patterns = ['url.page' => '/pages/{slug}', 'url.post' => '/stories/{slug}'];
    $preview = $migration->dryRun($patterns);
    expect($preview['collisions'])->toBe([])
        ->and(collect($preview['changes'])->first(fn ($change) => $change['id'] === $vi->id)['new'])->toBe('/')
        ->and(collect($preview['changes'])->first(fn ($change) => $change['id'] === $en->id)['new'])->toBe('/en')
        ->and(collect($preview['aliases'])->pluck('path'))->toContain('/pages/migration-vi-home', '/en/pages/migration-en-home', '/ancient-home')
        ->and(UrlRoute::query()->where('path', '/ancient-home')->value('redirect_path'))->toBe('/migration-vi-home');

    $applied = $migration->apply($patterns);
    expect($applied['collisions'])->toBe([])->and($applied['aliases'])->toBe($preview['aliases']);
    $this->get('/')->assertOk()->assertSee('Migration VI home')->assertSee('rel="canonical" href="'.config('app.url').'/', false)
        ->assertSee('hreflang="en" href="'.config('app.url').'/en"', false);
    $this->get('/en')->assertOk()->assertSee('Migration EN home')->assertSee('rel="canonical" href="'.config('app.url').'/en', false);
    $this->get('/migration-vi-home?from=old')->assertRedirect('/?from=old');
    $this->get('/ancient-home?from=older')->assertRedirect('/?from=older');
    $this->get('/pages/migration-vi-home?from=pattern')->assertRedirect('/?from=pattern');
    $this->get('/en/migration-en-home?from=old')->assertRedirect('/en?from=old');
    $this->get('/en/pages/migration-en-home?from=pattern')->assertRedirect('/en?from=pattern');
    $this->get('/about')->assertRedirect('/pages/about');
    $this->get('/tin-tuc/migration-vi-home')->assertRedirect('/stories/migration-vi-home');
    expect(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($vi->id))->toBe('/')
        ->and(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($en->id))->toBe('/en')
        ->and(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($about->id))->toBe('/pages/about')
        ->and(app(\App\Cms\Routing\UrlRegistry::class)->pathFor($post->id))->toBe('/stories/migration-vi-home');

    $sitemap = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
    expect(substr_count($sitemap, '<loc>'.config('app.url').'/</loc>'))->toBe(1)
        ->and(substr_count($sitemap, '<loc>'.config('app.url').'/en</loc>'))->toBe(1)
        ->and($sitemap)->toContain('hreflang="vi" href="'.config('app.url').'/"')
        ->and($sitemap)->toContain('hreflang="en" href="'.config('app.url').'/en"')
        ->and($sitemap)->not->toContain('/pages/migration-vi-home')
        ->and($sitemap)->not->toContain('/en/pages/migration-en-home');

    $replacement = $content->saveDraft($admin, 'page', ['title' => 'Replacement VI home', 'slug' => 'replacement-vi-home', 'layout' => 'boxed', 'body' => '<p>new-vi-home</p>', 'locale' => 'vi']);
    $content->publish($admin, $replacement);
    $content->setHomepage($admin, $replacement->fresh(), 'vi');
    app()->setLocale('vi');
    $this->get('/')->assertOk()->assertSee('Replacement VI home')->assertSee('rel="canonical" href="'.config('app.url').'/', false);
    $this->get('/pages/replacement-vi-home?from=replacement')->assertRedirect('/?from=replacement');
    $this->get('/pages/migration-vi-home')->assertOk()->assertSee('Migration VI home')->assertSee('rel="canonical" href="'.config('app.url').'/pages/migration-vi-home', false);
    $this->get('/en')->assertOk()->assertSee('Migration EN home')->assertSee('rel="canonical" href="'.config('app.url').'/en', false);
});

it('falls back for an invalid or unavailable project theme', function (): void {
    config(['project.theme' => '../untrusted']);
    expect(app(ThemeViewResolver::class)->resolve('home'))->toBe('cms.home');

    // Invalid theme configuration is skipped at bootstrap, not thrown as an app boot error.
    $provider = new ProjectExtensionServiceProvider(app(), storage_path('framework/testing/invalid-project-theme'));
    expect(fn () => $provider->boot())->not->toThrow(Throwable::class)
        ->and(app(ThemeViewResolver::class)->resolve('detail'))->toBe('cms.detail');

    config(['project.theme' => 'theme-does-not-exist']);
    expect(app(ThemeViewResolver::class)->resolve('catalog'))->toBe('cms.catalog')
        ->and(app(ThemeViewResolver::class)->resolve('term'))->toBe('cms.term')
        ->and(app(ThemeViewResolver::class)->resolve('search'))->toBe('cms.search');
    $this->get('/')->assertOk()->assertSee('Universal CMS');
});
