<?php

use App\Cms\Content\ContentService;
use App\Cms\Routing\UrlRegistry;
use App\Models\{PublishedContent, UrlRoute, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function routeActor(): User
{
    return User::create(['name' => 'Route Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

it('keeps one winner for same path (AC01)', function () {
    $actor = routeActor();
    $svc = app(ContentService::class);

    $a = $svc->saveDraft($actor, 'page', ['title' => 'A', 'slug' => 'about', 'layout' => 'boxed', 'body' => '<p>a</p>', 'locale' => 'vi']);
    $svc->publish($actor, $a);

    $b = $svc->saveDraft($actor, 'page', ['title' => 'B', 'slug' => 'about-2', 'layout' => 'boxed', 'body' => '<p>b</p>', 'locale' => 'vi', 'custom_path' => '/about']);
    expect(fn () => $svc->publish($actor, $b))->toThrow(ValidationException::class);

    // Original canonical owner remains intact.
    expect(app(UrlRegistry::class)->pathFor($a->id))->toBe('/about');
    expect(UrlRoute::where('path', '/about')->count())->toBe(1);
    expect(UrlRoute::where('path', '/about')->value('content_id'))->toBe($a->id);
});

it('reserves admin/api/system routes (AC02)', function () {
    $reg = app(UrlRegistry::class);
    foreach (['/admin', '/api', '/login', '/storage', '/livewire', '/search'] as $path) {
        expect(fn () => $reg->normalize($path))->toThrow(ValidationException::class);
    }
});

it('rejects encoded traversal and unsafe paths (AC03)', function () {
    $reg = app(UrlRegistry::class);
    foreach (['/../admin', '/about/../admin', '/about/%2e%2e/admin', '/about/..', '/a//b', '/a\\b', '/about?x=1'] as $path) {
        expect(fn () => $reg->normalize($path))->toThrow(ValidationException::class);
    }
});

it('redirects old slugs to current canonical after multiple renames (AC04)', function () {
    $actor = routeActor();
    $svc = app(ContentService::class);

    $page = $svc->saveDraft($actor, 'page', ['title' => 'About', 'slug' => 'about', 'layout' => 'boxed', 'body' => '<p>a</p>', 'locale' => 'vi']);
    $svc->publish($actor, $page);
    $this->get('/about')->assertOk();

    $page = $svc->saveDraft($actor, 'page', ['title' => 'About', 'slug' => 'about-us', 'layout' => 'boxed', 'body' => '<p>a</p>', 'locale' => 'vi'], $page->fresh(), $page->fresh()->lock_version);
    $svc->publish($actor, $page->fresh());
    $this->get('/about')->assertRedirect('/about-us');
    $this->get('/about-us')->assertOk();

    $page = $svc->saveDraft($actor, 'page', ['title' => 'About', 'slug' => 'gioi-thieu', 'layout' => 'boxed', 'body' => '<p>a</p>', 'locale' => 'vi'], $page->fresh(), $page->fresh()->lock_version);
    $svc->publish($actor, $page->fresh());
    $this->get('/about')->assertRedirect('/gioi-thieu');
    $this->get('/about-us')->assertRedirect('/gioi-thieu');
    $this->get('/gioi-thieu')->assertOk();
});

it('aggregates 404s safely (AC06)', function () {
    $this->get('/khong-co-trang-nay')->assertNotFound();
    $this->get('/khong-co-trang-nay')->assertNotFound();

    $row = DB::table('cms_404_logs')->where('path', '/khong-co-trang-nay')->first();
    expect($row)->not->toBeNull();
    expect((int) $row->hits)->toBe(2);

    // Unsafe/noisy paths are not stored.
    $this->get('/'.str_repeat('a', 200))->assertNotFound();
    expect(DB::table('cms_404_logs')->count())->toBe(1);
});

it('avoids redirect loops/chains by resolving directly to canonical (AC05)', function () {
    $actor = routeActor();
    $svc = app(ContentService::class);

    $page = $svc->saveDraft($actor, 'page', ['title' => 'Chain', 'slug' => 'v1', 'layout' => 'boxed', 'body' => '<p>x</p>', 'locale' => 'vi']);
    $svc->publish($actor, $page);
    foreach (['v2', 'v3', 'v4'] as $slug) {
        $page = $svc->saveDraft($actor, 'page', ['title' => 'Chain', 'slug' => $slug, 'layout' => 'boxed', 'body' => '<p>x</p>', 'locale' => 'vi'], $page->fresh(), $page->fresh()->lock_version);
        $svc->publish($actor, $page->fresh());
    }

    // Every historical path is a single-hop redirect to final canonical.
    foreach (['/v1', '/v2', '/v3'] as $old) {
        $res = $this->get($old);
        $res->assertRedirect('/v4');
        expect($res->headers->get('Location'))->toBe(url('/v4'));
    }
    $this->get('/v4')->assertOk();

    // No self-redirect / no extra route rows pointing elsewhere.
    expect(\App\Models\UrlRoute::where('content_id', $page->id)->where('canonical', true)->count())->toBe(1);
});
