<?php

use App\Cms\Content\ContentService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function seoActor(): User
{
    return User::create(['name' => 'SEO Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

it('falls back meta title/description correctly (AC01)', function () {
    $actor = seoActor();
    $svc = app(ContentService::class);

    $content = $svc->saveDraft($actor, 'post', [
        'title' => 'Fallback Title',
        'slug' => 'fallback-title',
        'layout' => 'boxed',
        'excerpt' => 'Fallback excerpt',
        'body' => '<p>body</p>',
    ]);
    $svc->publish($actor, $content);
    $path = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($content->id);

    $html = (string) $this->get($path)->assertOk()->getContent();
    expect($html)->toContain('<title>Fallback Title</title>')
        ->and($html)->toContain('meta name="description" content="Fallback excerpt"')
        ->and($html)->toContain('meta property="og:title" content="Fallback Title"');

    $content = $svc->saveDraft($actor, 'post', [
        'title' => 'Fallback Title',
        'slug' => 'fallback-title',
        'layout' => 'boxed',
        'excerpt' => 'Fallback excerpt',
        'body' => '<p>body</p>',
        'seo_title' => 'SEO Title',
        'seo_description' => 'SEO Description',
    ], $content->fresh(), $content->fresh()->lock_version);
    $svc->publish($actor, $content->fresh());

    $html2 = (string) $this->get($path)->assertOk()->getContent();
    expect($html2)->toContain('<title>SEO Title</title>')
        ->and($html2)->toContain('meta name="description" content="SEO Description"');
});

it('keeps draft/private/noindex out of sitemap (AC02)', function () {
    $actor = seoActor();
    $svc = app(ContentService::class);

    $public = $svc->saveDraft($actor, 'post', ['title' => 'Public', 'slug' => 'public-post', 'layout' => 'boxed', 'body' => '<p>x</p>']);
    $svc->publish($actor, $public);

    $draft = $svc->saveDraft($actor, 'post', ['title' => 'Draft', 'slug' => 'draft-post', 'layout' => 'boxed', 'body' => '<p>x</p>']);

    $private = $svc->saveDraft($actor, 'post', ['title' => 'Private', 'slug' => 'private-post', 'layout' => 'boxed', 'body' => '<p>x</p>']);
    $svc->publish($actor, $private);
    $svc->setPrivate($actor, $private->fresh());

    $noindex = $svc->saveDraft($actor, 'post', ['title' => 'Noindex', 'slug' => 'noindex-post', 'layout' => 'boxed', 'body' => '<p>x</p>', 'noindex' => true]);
    $svc->publish($actor, $noindex);

    $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($xml)->toContain('/public-post')
        ->and($xml)->not->toContain('/draft-post')
        ->and($xml)->not->toContain('/private-post')
        ->and($xml)->not->toContain('/noindex-post');
});

it('uses configured host for canonical and does not trust request host (AC03)', function () {
    config()->set('app.url', 'https://example.test');
    \Illuminate\Support\Facades\URL::forceRootUrl('https://example.test');
    $actor = seoActor();
    $svc = app(ContentService::class);
    $page = $svc->saveDraft($actor, 'page', ['title' => 'Host', 'slug' => 'host-safe', 'layout' => 'boxed', 'body' => '<p>x</p>']);
    $svc->publish($actor, $page);

    $html = (string) $this->get('/host-safe', ['Host' => 'evil.test'])->assertOk()->getContent();
    expect($html)->toContain('<link rel="canonical" href="https://example.test/host-safe">')
        ->and($html)->not->toContain('http://evil.test/host-safe')
        ->and($html)->not->toContain('https://evil.test/host-safe');
});

it('escapes JSON-LD and includes only truthful fields (AC04)', function () {
    $actor = seoActor();
    $svc = app(ContentService::class);
    $post = $svc->saveDraft($actor, 'post', [
        'title' => 'JSON <script>alert(1)</script>',
        'slug' => 'json-safe',
        'layout' => 'boxed',
        'excerpt' => 'Excerpt with </script><img onerror=x>',
        'body' => '<p>x</p>',
    ]);
    $svc->publish($actor, $post);

    $path = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($post->id);
    $html = (string) $this->get($path)->assertOk()->getContent();
    preg_match('/<script type="application\\/ld\\+json">(.*?)<\\/script>/s', $html, $m);
    $jsonLd = $m[1] ?? '';
    expect($html)->toContain('application/ld+json')
        ->and($jsonLd)->toContain('\\u003Cscript\\u003Ealert(1)\\u003C/script\\u003E')
        ->and($jsonLd)->not->toContain('<script')
        ->and($jsonLd)->not->toContain('</script>')
        ->and($jsonLd)->not->toContain('<img')
        ->and($html)->not->toContain('"price"')
        ->and($html)->not->toContain('"offers"')
        ->and($html)->not->toContain('"aggregateRating"');
});

it('renders valid home JSON-LD graph and avoids invented quote-only product offers', function () {
    $home=(string)$this->get('/')->assertOk()->getContent();
    preg_match('/<script type="application\\/ld\\+json">(.*?)<\\/script>/s',$home,$match);
    $data=json_decode($match[1]??'',true);
    expect(json_last_error())->toBe(JSON_ERROR_NONE)
        ->and($home)->toContain('<h1>')
        ->and($data['@context']??null)->toBe('https://schema.org')
        ->and($data['@graph'][0]['@type']??null)->toBe('Organization')
        ->and($data['@graph'][1]['@type']??null)->toBe('WebSite');

    $actor=seoActor();
    $service=app(ContentService::class);
    $product=$service->saveDraft($actor,'product',['title'=>'Quote only','slug'=>'quote-only-seo','layout'=>'boxed','body'=>'<p>Quote</p>','price'=>null,'currency'=>null]);
    $service->publish($actor,$product);
    $url=app(\App\Cms\Routing\UrlRegistry::class)->pathFor($product->id);
    $html=(string)$this->get($url)->assertOk()->getContent();
    preg_match('/<script type="application\\/ld\\+json">(.*?)<\\/script>/s',$html,$match);
    $schema=json_decode($match[1]??'',true);
    $productSchema=collect($schema['@graph']??[$schema])->first(fn($entry)=>($entry['@type']??null)==='Product');
    expect(json_last_error())->toBe(JSON_ERROR_NONE)
        ->and($productSchema)->not->toBeNull()
        ->and($productSchema)->not->toHaveKey('offers')
        ->and($productSchema)->not->toHaveKey('aggregateRating');
});

it('uses the same sale amount for visible product price and Product JSON-LD', function () {
    $actor = seoActor();
    $service = app(ContentService::class);
    $product = $service->saveDraft($actor, 'product', [
        'title' => 'Price alignment', 'slug' => 'price-alignment', 'layout' => 'boxed', 'body' => '<p>Price test</p>',
        'price' => 100, 'sale_price' => 80, 'currency' => 'USD',
    ]);
    $service->publish($actor, $product);
    $path = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($product->id);
    $response = $this->get($path)->assertOk();
    $html = $response->getContent();
    preg_match('/<script type="application\\/ld\\+json">(.*?)<\\/script>/s', $html, $match);
    $graph = json_decode($match[1] ?? '', true);
    $schema = collect($graph['@graph'] ?? [$graph])->first(fn ($entry) => ($entry['@type'] ?? null) === 'Product');

    expect($html)->toContain(app(\App\Cms\Content\PricePresenter::class)->present(100, 80, 'USD')['current'])
        ->and($schema['offers']['price'] ?? null)->toBe('80')
        ->and($schema['offers']['priceCurrency'] ?? null)->toBe('USD');
});

it('updates sitemap canonical after slug change (AC05)', function () {
    $actor = seoActor();
    $svc = app(ContentService::class);
    $page = $svc->saveDraft($actor, 'page', ['title' => 'Slug Change', 'slug' => 'old-slug', 'layout' => 'boxed', 'body' => '<p>x</p>']);
    $svc->publish($actor, $page);

    $xml1 = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($xml1)->toContain('/old-slug');

    $page = $svc->saveDraft($actor, 'page', ['title' => 'Slug Change', 'slug' => 'new-slug', 'layout' => 'boxed', 'body' => '<p>x</p>'], $page->fresh(), $page->fresh()->lock_version);
    $svc->publish($actor, $page->fresh());

    $xml2 = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($xml2)->toContain('/new-slug')
        ->and($xml2)->not->toContain('/old-slug');
});

it('renders robots noindex/follow for noindex content (AC06)', function () {
    $actor = seoActor();
    $svc = app(ContentService::class);
    $page = $svc->saveDraft($actor, 'page', ['title' => 'Noindex Meta', 'slug' => 'noindex-meta', 'layout' => 'boxed', 'body' => '<p>x</p>', 'noindex' => true]);
    $svc->publish($actor, $page);

    $html = (string) $this->get('/noindex-meta')->assertOk()->getContent();
    expect($html)->toContain('<meta name="robots" content="noindex,follow">');
});

it('updates menu link and sitemap after slug change (AC05)', function () {
    $actor = seoActor();
    $svc = app(ContentService::class);
    $page = $svc->saveDraft($actor, 'page', ['title' => 'Lien he', 'slug' => 'lien-he', 'layout' => 'boxed', 'body' => '<p>x</p>']);
    $svc->publish($actor, $page);

    \App\Models\Menu::create([
        'key' => 'primary',
        'name' => 'Primary',
        'items' => [['label' => 'Liên hệ', 'content_id' => $page->id]],
    ]);

    $menuHtml = app(\App\Cms\Rendering\ComponentRegistry::class)->render('menu', ['name' => 'primary']);
    expect($menuHtml)->toContain('href="/lien-he"');

    $page = $svc->saveDraft($actor, 'page', ['title' => 'Lien he', 'slug' => 'contact', 'layout' => 'boxed', 'body' => '<p>x</p>'], $page->fresh(), $page->fresh()->lock_version);
    $svc->publish($actor, $page->fresh());

    $menuHtml2 = app(\App\Cms\Rendering\ComponentRegistry::class)->render('menu', ['name' => 'primary']);
    expect($menuHtml2)->toContain('href="/contact"')
        ->and($menuHtml2)->not->toContain('href="/lien-he"');

    $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($xml)->toContain('/contact')
        ->and($xml)->not->toContain('/lien-he');
});

it('updates breadcrumb menu and sitemap after slug change (AC05 full)', function () {
    $actor = seoActor();
    $svc = app(ContentService::class);

    $parent = $svc->saveDraft($actor, 'page', ['title' => 'Cha', 'slug' => 'cha', 'layout' => 'boxed', 'body' => '<p>cha</p>']);
    $svc->publish($actor, $parent);

    $child = $svc->saveDraft($actor, 'page', ['title' => 'Con', 'slug' => 'con', 'layout' => 'boxed', 'body' => '<p>con</p>', 'parent_id' => $parent->id]);
    $svc->publish($actor, $child);

    \App\Models\Menu::create(['key' => 'primary', 'name' => 'Primary', 'items' => [['label' => 'Cha', 'content_id' => $parent->id]]]);

    $childPath = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($child->id);
    $html1 = (string) $this->get($childPath)->assertOk()->getContent();
    expect($html1)->toContain('href="/cha"')
        ->and($html1)->toContain('Con');

    $menu1 = app(\App\Cms\Rendering\ComponentRegistry::class)->render('menu', ['name' => 'primary']);
    expect($menu1)->toContain('href="/cha"');

    // Rename parent slug.
    $parent = $svc->saveDraft($actor, 'page', ['title' => 'Cha', 'slug' => 'cha-moi', 'layout' => 'boxed', 'body' => '<p>cha</p>'], $parent->fresh(), $parent->fresh()->lock_version);
    $svc->publish($actor, $parent->fresh());

    $html2 = (string) $this->get($childPath)->assertOk()->getContent();
    expect($html2)->toContain('href="/cha-moi"')
        ->and($html2)->not->toContain('href="/cha"');

    $menu2 = app(\App\Cms\Rendering\ComponentRegistry::class)->render('menu', ['name' => 'primary']);
    expect($menu2)->toContain('href="/cha-moi"')
        ->and($menu2)->not->toContain('href="/cha"');

    $xml = (string) $this->get('/sitemap.xml')->assertOk()->getContent();
    expect($xml)->toContain('/cha-moi')
        ->and($xml)->not->toContain('/cha"');
});
