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

it('validates decimal price and sale rules (AC02)', function () {
    $actor = productActor();
    $svc = app(ContentService::class);

    // valid decimal + valid sale
    $ok = $svc->saveDraft($actor, 'product', [
        'title' => 'Sale OK', 'slug' => 'sale-ok', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'price' => 123456.7890, 'sale_price' => 100000.0000, 'currency' => 'VND',
    ]);
    $detail = $ok->product()->firstOrFail();
    expect((string) $detail->price)->toBe('123456.7890')
        ->and((string) $detail->sale_price)->toBe('100000.0000')
        ->and($detail->currency)->toBe('VND');

    // sale greater than price rejected
    expect(fn () => $svc->saveDraft($actor, 'product', [
        'title' => 'Bad Sale', 'slug' => 'bad-sale', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'price' => 100, 'sale_price' => 200,
    ]))->toThrow(ValidationException::class);

    // sale without price rejected
    expect(fn () => $svc->saveDraft($actor, 'product', [
        'title' => 'No Price', 'slug' => 'no-price', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'sale_price' => 50,
    ]))->toThrow(ValidationException::class);

    // negative price rejected
    expect(fn () => $svc->saveDraft($actor, 'product', [
        'title' => 'Neg', 'slug' => 'neg', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'price' => -1,
    ]))->toThrow(ValidationException::class);
});

it('uses canonical links for product and related posts (AC05)', function () {
    $actor = productActor();
    $svc = app(ContentService::class);

    $post = $svc->saveDraft($actor, 'post', [
        'title' => 'Related Post', 'slug' => 'related-post', 'layout' => 'boxed', 'body' => '<p>post</p>',
    ]);
    $svc->publish($actor, $post);

    $product = $svc->saveDraft($actor, 'product', [
        'title' => 'Canon Product', 'slug' => 'canon-product', 'layout' => 'boxed', 'body' => '<p>prod</p>',
        'price' => 1000, 'related_ids' => [$post->id],
    ]);
    $svc->publish($actor, $product);

    $productPath = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($product->id);
    expect($productPath)->toBe('/san-pham/canon-product');
    $html1 = (string) $this->get($productPath)->assertOk()->getContent();
    expect($html1)->toContain('<link rel="canonical" href="')
        ->and($html1)->toContain('/san-pham/canon-product')
        ->and($html1)->toContain('href="/tin-tuc/related-post"');

    // Rename related post slug; product page should show new canonical link.
    $post = $svc->saveDraft($actor, 'post', [
        'title' => 'Related Post', 'slug' => 'related-post-moi', 'layout' => 'boxed', 'body' => '<p>post</p>',
    ], $post->fresh(), $post->fresh()->lock_version);
    $svc->publish($actor, $post->fresh());

    $html2 = (string) $this->get($productPath)->assertOk()->getContent();
    expect($html2)->toContain('href="/tin-tuc/related-post-moi"')
        ->and($html2)->not->toContain('href="/tin-tuc/related-post"');
});

it('allows category/tag indexability to be configured (AC06)', function () {
    $indexable = \App\Models\Term::create(['taxonomy' => 'product_category', 'name' => 'Điện thoại', 'slug' => 'dien-thoai']);
    $noindex = \App\Models\Term::create(['taxonomy' => 'tag', 'name' => 'Nội bộ', 'slug' => 'noi-bo', 'noindex' => true]);

    expect($indexable->fresh()->isIndexable())->toBeTrue()
        ->and($noindex->fresh()->isIndexable())->toBeFalse()
        ->and(\App\Models\Term::indexable()->pluck('id')->all())->toContain($indexable->id)
        ->and(\App\Models\Term::indexable()->pluck('id')->all())->not->toContain($noindex->id);
});
