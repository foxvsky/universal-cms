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
