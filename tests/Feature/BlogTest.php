<?php

use App\Cms\Content\{ContentService, QueryEngine};
use App\Models\{PublishedContent, User};
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function blogActor(): User
{
    return User::create(['name' => 'Blog Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

it('does not list draft posts in public query (AC02)', function () {
    $actor = blogActor();
    $svc = app(ContentService::class);

    $draft = $svc->saveDraft($actor, 'post', [
        'title' => 'Draft Post', 'slug' => 'draft-post', 'layout' => 'boxed', 'body' => '<p>draft</p>',
    ]);
    $published = $svc->saveDraft($actor, 'post', [
        'title' => 'Published Post', 'slug' => 'published-post', 'layout' => 'boxed', 'body' => '<p>published</p>',
    ]);
    $svc->publish($actor, $published);

    $ids = app(QueryEngine::class)->query('post', null, 'latest', 'vi')->pluck('content_id')->all();
    expect($ids)->toContain($published->id)->not->toContain($draft->id);
});

it('excludes hidden related items for posts (AC04)', function () {
    $actor = blogActor();
    $svc = app(ContentService::class);

    $visible = $svc->saveDraft($actor, 'product', [
        'title' => 'Visible Product', 'slug' => 'visible-product', 'layout' => 'boxed', 'body' => '<p>x</p>', 'price' => 100,
    ]);
    $svc->publish($actor, $visible);
    $hidden = $svc->saveDraft($actor, 'post', [
        'title' => 'Hidden Post', 'slug' => 'hidden-post', 'layout' => 'boxed', 'body' => '<p>x</p>',
    ]);
    $svc->publish($actor, $hidden);
    $svc->setPrivate($actor, $hidden);

    $owner = $svc->saveDraft($actor, 'post', [
        'title' => 'Owner', 'slug' => 'owner-post', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'related_ids' => [$visible->id, $hidden->id],
    ]);
    $svc->publish($actor, $owner);

    $pub = PublishedContent::where('content_id', $owner->id)->firstOrFail();
    $related = app(QueryEngine::class)->related($pub);
    expect($related->pluck('content_id')->all())->toBe([$visible->id]);
});

it('restores an old post revision (AC05)', function () {
    $actor = blogActor();
    $svc = app(ContentService::class);

    $post = $svc->saveDraft($actor, 'post', [
        'title' => 'V1', 'slug' => 'post-v1', 'layout' => 'boxed', 'body' => '<p>v1</p>',
    ]);
    $rev1 = $post->revisions()->latest('id')->first();

    $post = $svc->saveDraft($actor, 'post', [
        'title' => 'V2', 'slug' => 'post-v1', 'layout' => 'boxed', 'body' => '<p>v2</p>',
    ], $post, $post->lock_version);

    $restored = $svc->restore($actor, $post->fresh(), $rev1->id);
    $snapshot = $restored->fresh()->revisions()->latest('id')->value('snapshot');
    expect($snapshot['title'])->toBe('V1')
        ->and($snapshot['body'])->toContain('v1');
});

it('generates unique TOC IDs for headings (AC03)', function () {
    $toc = app(\App\Cms\Content\TableOfContents::class);
    $html = '<h2>Giới thiệu</h2><p>A</p><h3>Chi tiết</h3><h2>Giới thiệu</h2><h3>Chi tiết</h3><h2>  </h2>';
    $result = $toc->build($html);

    expect($result['items'])->toHaveCount(4)
        ->and(array_column($result['items'], 'id'))->toBe(['gioi-thieu', 'chi-tiet', 'gioi-thieu-2', 'chi-tiet-2']);

    // IDs are injected into HTML.
    expect($result['html'])->toContain('id="gioi-thieu"')
        ->and($result['html'])->toContain('id="gioi-thieu-2"')
        ->and($result['html'])->toContain('id="chi-tiet-2"');
});

it('renders TOC with unique anchors on public post page (AC03)', function () {
    $actor = blogActor();
    $svc = app(ContentService::class);
    $post = $svc->saveDraft($actor, 'post', [
        'title' => 'TOC Post', 'slug' => 'toc-post', 'layout' => 'boxed',
        'body' => '<h2>Giới thiệu</h2><p>A</p><h2>Giới thiệu</h2><p>B</p><h3>Chi tiết</h3>',
    ]);
    $svc->publish($actor, $post);

    $path = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($post->id);
    expect($path)->not->toBeNull();

    $res = $this->get($path);
    $res->assertOk();
    $html = (string) $res->getContent();
    expect($html)->toContain('class="toc"')
        ->and($html)->toContain('href="#gioi-thieu"')
        ->and($html)->toContain('href="#gioi-thieu-2"')
        ->and($html)->toContain('id="gioi-thieu-2"')
        ->and($html)->toContain('id="chi-tiet"');
});

it('renders canonical/meta/OG and Article schema for published post (AC01)', function () {
    config()->set('app.url', 'https://example.test');
    \Illuminate\Support\Facades\URL::forceRootUrl('https://example.test');
    $actor = blogActor();
    $svc = app(ContentService::class);

    $post = $svc->saveDraft($actor, 'post', [
        'title' => 'Bai viet SEO',
        'slug' => 'bai-viet-seo',
        'layout' => 'boxed',
        'excerpt' => 'Mo ta bai viet',
        'body' => '<p>Noi dung</p>',
    ]);
    $svc->publish($actor, $post);

    $path = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($post->id);
    $html = (string) $this->get($path)->assertOk()->getContent();

    expect($html)->toContain('<link rel="canonical" href="https://example.test'.$path.'">')
        ->and($html)->toContain('<meta name="description" content="Mo ta bai viet"')
        ->and(substr_count($html, '<title>Bai viet SEO</title>'))->toBe(1)
        ->and(substr_count($html, '<meta name="description" content="Mo ta bai viet"'))->toBe(1)
        ->and($html)->toContain('<meta property="og:title" content="Bai viet SEO"')
        ->and($html)->toContain('<meta property="og:description" content="Mo ta bai viet"');

    preg_match('/<script type="application\\/ld\\+json">(.*?)<\\/script>/s', $html, $m);
    $graph = json_decode(html_entity_decode($m[1] ?? '{}', ENT_QUOTES), true)['@graph'] ?? [];
    $article = collect($graph)->first(fn (array $node) => in_array($node['@type'] ?? null, ['Article', 'BlogPosting'], true));
    expect($article['@type'] ?? null)->toBe('BlogPosting')
        ->and($article['headline'] ?? null)->toBe('Bai viet SEO')
        ->and($article['url'] ?? null)->toBe('https://example.test'.$path)
        ->and($article['description'] ?? null)->toBe('Mo ta bai viet')
        ->and($article['datePublished'] ?? null)->toBe(\App\Models\PublishedContent::where('content_id', $post->id)->firstOrFail()->published_at->toAtomString())
        ->and($article['dateModified'] ?? null)->toBe(\App\Models\PublishedContent::where('content_id', $post->id)->firstOrFail()->updated_at->toAtomString());
});
