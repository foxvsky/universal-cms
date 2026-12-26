<?php

use App\Cms\Content\ContentService;
use App\Models\{Media, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function pageActor(): User
{
    return User::create(['name' => 'Page Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

function pageMedia(string $name = 'img.png'): Media
{
    Storage::fake('local');
    $img = imagecreatetruecolor(10, 10); ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
    $uuid = (string) \Illuminate\Support\Str::uuid();
    Storage::disk('local')->put("media/{$uuid}/v1/original.png", $bytes);
    return Media::create(['uuid'=>$uuid,'name'=>$name,'disk'=>'local','path'=>"media/{$uuid}/v1/original.png",'mime'=>'image/png','width'=>10,'height'=>10,'size'=>strlen($bytes),'sha256'=>hash('sha256',$bytes),'version'=>1,'is_private'=>false,'status'=>'ready']);
}

it('stores page media references as IDs (AC01)', function () {
    $actor = pageActor();
    $svc = app(ContentService::class);
    $featured = pageMedia('featured.png');
    $hero = pageMedia('hero.png');
    $mobile = pageMedia('mobile.png');
    $g1 = pageMedia('g1.png');
    $g2 = pageMedia('g2.png');

    $page = $svc->saveDraft($actor, 'page', [
        'title' => 'Media Page', 'slug' => 'media-page', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'featured_media_id' => $featured->id,
        'hero_media_id' => $hero->id,
        'hero_mobile_media_id' => $mobile->id,
        'gallery' => [$g1->id, $g2->id],
    ]);
    $svc->publish($actor, $page);

    $fresh = $page->fresh();
    $detail = $fresh->page()->firstOrFail();
    expect((int)$fresh->featured_media_id)->toBe($featured->id)
        ->and((int)$detail->hero_media_id)->toBe($hero->id)
        ->and((int)$detail->hero_mobile_media_id)->toBe($mobile->id)
        ->and($fresh->gallery)->toBe([$g1->id, $g2->id]);

    $snapshot = $fresh->revisions()->latest('id')->value('snapshot');
    expect($snapshot['featured_media_id'])->toBe($featured->id)
        ->and($snapshot['hero_media_id'])->toBe($hero->id)
        ->and($snapshot['hero_mobile_media_id'])->toBe($mobile->id)
        ->and($snapshot['gallery'])->toBe([$g1->id, $g2->id]);
});

it('blocks page parent cycles (AC02)', function () {
    $actor = pageActor();
    $svc = app(ContentService::class);

    $a = $svc->saveDraft($actor, 'page', ['title' => 'A', 'slug' => 'a', 'layout' => 'boxed', 'body' => '<p>a</p>']);
    $b = $svc->saveDraft($actor, 'page', ['title' => 'B', 'slug' => 'b', 'layout' => 'boxed', 'body' => '<p>b</p>', 'parent_id' => $a->id]);
    $c = $svc->saveDraft($actor, 'page', ['title' => 'C', 'slug' => 'c', 'layout' => 'boxed', 'body' => '<p>c</p>', 'parent_id' => $b->id]);

    expect((int)$b->fresh()->page()->value('parent_id'))->toBe($a->id);

    // self parent
    expect(fn () => $svc->saveDraft($actor, 'page', [
        'title' => 'A', 'slug' => 'a', 'layout' => 'boxed', 'body' => '<p>a</p>', 'parent_id' => $a->id,
    ], $a->fresh(), $a->fresh()->lock_version))->toThrow(\Illuminate\Validation\ValidationException::class);

    // ancestor cycle: A -> C would create loop
    expect(fn () => $svc->saveDraft($actor, 'page', [
        'title' => 'A', 'slug' => 'a', 'layout' => 'boxed', 'body' => '<p>a</p>', 'parent_id' => $c->id,
    ], $a->fresh(), $a->fresh()->lock_version))->toThrow(\Illuminate\Validation\ValidationException::class);
});

it('enforces one homepage per locale (AC03)', function () {
    $actor = pageActor();
    $svc = app(ContentService::class);

    $a = $svc->saveDraft($actor, 'page', ['title' => 'Home A', 'slug' => 'home-a', 'layout' => 'boxed', 'body' => '<p>a</p>', 'locale' => 'vi']);
    $svc->publish($actor, $a);
    $svc->setHomepage($actor, $a->fresh(), 'vi');

    $this->assertDatabaseHas('cms_homepages', ['locale' => 'vi', 'content_id' => $a->id]);

    // Setting another page for same locale replaces it.
    $b = $svc->saveDraft($actor, 'page', ['title' => 'Home B', 'slug' => 'home-b', 'layout' => 'boxed', 'body' => '<p>b</p>', 'locale' => 'vi']);
    $svc->publish($actor, $b);
    $svc->setHomepage($actor, $b->fresh(), 'vi');

    $this->assertDatabaseHas('cms_homepages', ['locale' => 'vi', 'content_id' => $b->id]);
    expect(\Illuminate\Support\Facades\DB::table('cms_homepages')->where('locale', 'vi')->count())->toBe(1);

    // Unpublished page cannot be homepage.
    $draft = $svc->saveDraft($actor, 'page', ['title' => 'Draft', 'slug' => 'draft-home', 'layout' => 'boxed', 'body' => '<p>d</p>', 'locale' => 'vi']);
    expect(fn () => $svc->setHomepage($actor, $draft, 'vi'))->toThrow(\Illuminate\Validation\ValidationException::class);

    // Non-root page cannot be homepage.
    $child = $svc->saveDraft($actor, 'page', ['title' => 'Child', 'slug' => 'child-home', 'layout' => 'boxed', 'body' => '<p>c</p>', 'locale' => 'vi', 'parent_id' => $b->id]);
    $svc->publish($actor, $child);
    expect(fn () => $svc->setHomepage($actor, $child->fresh(), 'vi'))->toThrow(\Illuminate\Validation\ValidationException::class);
});

it('requires safe fallback/replacement when unpublishing homepage (AC04)', function () {
    $actor = pageActor();
    $svc = app(ContentService::class);

    $home = $svc->saveDraft($actor, 'page', ['title' => 'Home', 'slug' => 'home', 'layout' => 'boxed', 'body' => '<p>h</p>', 'locale' => 'vi']);
    $svc->publish($actor, $home);
    $svc->setHomepage($actor, $home->fresh(), 'vi');

    // Direct unpublish blocked.
    expect(fn () => $svc->unpublish($actor, $home->fresh()))->toThrow(\Illuminate\Validation\ValidationException::class);
    $this->assertDatabaseHas('cms_homepages', ['locale' => 'vi', 'content_id' => $home->id]);

    // Unpublish with replacement works.
    $replacement = $svc->saveDraft($actor, 'page', ['title' => 'Home2', 'slug' => 'home2', 'layout' => 'boxed', 'body' => '<p>h2</p>', 'locale' => 'vi']);
    $svc->publish($actor, $replacement);
    $svc->unpublish($actor, $home->fresh(), $replacement->id);

    $this->assertDatabaseHas('cms_homepages', ['locale' => 'vi', 'content_id' => $replacement->id]);
    expect(\App\Models\PublishedContent::where('content_id', $home->id)->exists())->toBeFalse();
});

it('shows set-homepage action on page edit screen', function () {
    $actor = pageActor();
    $svc = app(ContentService::class);
    $page = $svc->saveDraft($actor, 'page', ['title' => 'Home UI', 'slug' => 'home-ui', 'layout' => 'boxed', 'body' => '<p>x</p>']);
    $svc->publish($actor, $page);

    $this->actingAs($actor)->get('/admin/pages/' . $page->id . '/edit')
        ->assertOk()
        ->assertSee('Đặt làm homepage');
});

it('shows homepage locale on page list', function () {
    $actor = pageActor();
    $svc = app(ContentService::class);
    $page = $svc->saveDraft($actor, 'page', ['title' => 'Home List', 'slug' => 'home-list', 'layout' => 'boxed', 'body' => '<p>x</p>', 'locale' => 'vi']);
    $svc->publish($actor, $page);
    $svc->setHomepage($actor, $page->fresh(), 'vi');

    $this->actingAs($actor)->get('/admin/pages')
        ->assertOk()
        ->assertSee('Homepage')
        ->assertSee('vi');
});

it('keeps root page route unique per locale and handles conflicts (AC05)', function () {
    $actor = pageActor();
    $svc = app(ContentService::class);

    $vi = $svc->saveDraft($actor, 'page', ['title' => 'About VI', 'slug' => 'about', 'layout' => 'boxed', 'body' => '<p>vi</p>', 'locale' => 'vi']);
    $svc->publish($actor, $vi);
    $pathVi = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($vi->id);
    expect($pathVi)->toBe('/about');

    // Same-locale conflict is rejected.
    $vi2 = $svc->saveDraft($actor, 'page', ['title' => 'About VI 2', 'slug' => 'about', 'layout' => 'boxed', 'body' => '<p>vi2</p>', 'locale' => 'vi']);
    expect(fn () => $svc->publish($actor, $vi2))->toThrow(\Illuminate\Validation\ValidationException::class);

    // Same slug in another locale gets locale-prefixed path and is allowed.
    $en = $svc->saveDraft($actor, 'page', ['title' => 'About EN', 'slug' => 'about', 'layout' => 'boxed', 'body' => '<p>en</p>', 'locale' => 'en']);
    $svc->publish($actor, $en);
    $pathEn = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($en->id);
    expect($pathEn)->toBe('/en/about');

    // English page cannot claim a non-/en root path.
    $bad = $svc->saveDraft($actor, 'page', ['title' => 'Bad EN', 'slug' => 'bad', 'layout' => 'boxed', 'body' => '<p>x</p>', 'locale' => 'en', 'custom_path' => '/about-us']);
    expect(fn () => $svc->publish($actor, $bad))->toThrow(\Illuminate\Validation\ValidationException::class);
});

it('renders full-width and sidebar page layouts (AC06)', function () {
    $actor = pageActor();
    $svc = app(ContentService::class);

    $full = $svc->saveDraft($actor, 'page', ['title' => 'Full Page', 'slug' => 'full-page', 'layout' => 'full', 'body' => '<p>full</p>']);
    $svc->publish($actor, $full);
    $fullPath = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($full->id);
    $fullRes = $this->get($fullPath);
    $fullRes->assertOk();
    $fullHtml = (string) $fullRes->getContent();
    expect($fullHtml)->toContain('content-layout full')
        ->and($fullHtml)->not->toContain('<aside>');

    $sidebar = $svc->saveDraft($actor, 'page', ['title' => 'Sidebar Page', 'slug' => 'sidebar-page', 'layout' => 'right', 'body' => '<p>side</p>']);
    $svc->publish($actor, $sidebar);
    $sidePath = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($sidebar->id);
    $sideRes = $this->get($sidePath);
    $sideRes->assertOk();
    $sideHtml = (string) $sideRes->getContent();
    expect($sideHtml)->toContain('content-layout right')
        ->and($sideHtml)->toContain('<aside>');

    $blank = $svc->saveDraft($actor, 'page', ['title' => 'Blank Page', 'slug' => 'blank-page', 'layout' => 'blank', 'body' => '<p>blank</p>']);
    $svc->publish($actor, $blank);
    $blankPath = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($blank->id);
    $blankHtml = (string) $this->get($blankPath)->assertOk()->getContent();
    expect($blankHtml)->toContain('content-layout blank')
        ->and($blankHtml)->not->toContain('site-header')
        ->and($blankHtml)->not->toContain('site-footer');
});

it('shows parent page on page list (hierarchy)', function () {
    $actor = pageActor();
    $svc = app(ContentService::class);
    $parent = $svc->saveDraft($actor, 'page', ['title' => 'Trang cha', 'slug' => 'trang-cha', 'layout' => 'boxed', 'body' => '<p>cha</p>']);
    $child = $svc->saveDraft($actor, 'page', ['title' => 'Trang con', 'slug' => 'trang-con', 'layout' => 'boxed', 'body' => '<p>con</p>', 'parent_id' => $parent->id]);

    $this->actingAs($actor)->get('/admin/pages')
        ->assertOk()
        ->assertSee('Trang con')
        ->assertSee('Cha: Trang cha');
});
