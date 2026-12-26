<?php

use App\Cms\Content\{ContentService, QueryEngine};
use App\Models\{Media, PublishedContent, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function productActor(): User
{
    return User::create(['name' => 'Product Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

function makeMedia(string $name = 'img.png'): Media
{
    Storage::fake('local');
    $img = imagecreatetruecolor(10, 10); ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
    $uuid = (string) \Illuminate\Support\Str::uuid();
    Storage::disk('local')->put("media/{$uuid}/v1/original.png", $bytes);
    return Media::create(['uuid'=>$uuid,'name'=>$name,'disk'=>'local','path'=>"media/{$uuid}/v1/original.png",'mime'=>'image/png','width'=>10,'height'=>10,'size'=>strlen($bytes),'sha256'=>hash('sha256',$bytes),'version'=>1,'is_private'=>false,'status'=>'ready']);
}

it('rejects duplicate SKU (AC01)', function () {
    $actor = productActor();
    $svc = app(ContentService::class);

    $svc->saveDraft($actor, 'product', [
        'title' => 'P1', 'slug' => 'p1', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'sku' => 'SKU-001', 'price' => 1000,
    ]);

    expect(fn () => $svc->saveDraft($actor, 'product', [
        'title' => 'P2', 'slug' => 'p2', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'sku' => 'SKU-001', 'price' => 2000,
    ]))->toThrow(ValidationException::class);
});

it('does not list draft products in public query (AC03)', function () {
    $actor = productActor();
    $svc = app(ContentService::class);

    $draft = $svc->saveDraft($actor, 'product', [
        'title' => 'Draft Product', 'slug' => 'draft-product', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'price' => 1000,
    ]);
    $published = $svc->saveDraft($actor, 'product', [
        'title' => 'Published Product', 'slug' => 'published-product', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'price' => 2000,
    ]);
    $svc->publish($actor, $published);

    $ids = app(QueryEngine::class)->query('product', null, 'latest', 'vi')->pluck('content_id')->all();
    expect($ids)->toContain($published->id)->not->toContain($draft->id);
});

it('maintains gallery order (AC04)', function () {
    $actor = productActor();
    $svc = app(ContentService::class);
    $m1 = makeMedia('1.png');
    $m2 = makeMedia('2.png');
    $m3 = makeMedia('3.png');

    $c = $svc->saveDraft($actor, 'product', [
        'title' => 'Gallery', 'slug' => 'gallery', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'price' => 1000, 'gallery' => [$m3->id, $m1->id, $m2->id],
    ]);
    $svc->publish($actor, $c);

    $fresh = $c->fresh();
    expect($fresh->gallery)->toBe([$m3->id, $m1->id, $m2->id]);
    $pub = PublishedContent::where('content_id', $fresh->id)->firstOrFail();
    expect($pub->snapshot['gallery'] ?? [])->toBe([$m3->id, $m1->id, $m2->id]);
});
