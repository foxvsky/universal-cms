<?php

use App\Cms\Content\ContentService;
use App\Cms\Content\QueryEngine;
use App\Cms\Content\TaxonomyService;
use App\Cms\Core\Settings;
use App\Cms\Routing\UrlPatternMigration;
use App\Cms\Routing\UrlRegistry;
use App\Models\Term;
use App\Models\UrlRoute;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function routingAdmin(): User
{
    return User::create(['name' => 'Routing Admin', 'email' => uniqid().'@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

it('validates default route templates, rejects unsupported placeholders and reserves system paths', function () {
    $urls = app(UrlRegistry::class);
    expect(Settings::defaults()['url.post_archive'])->toBe('/tin-tuc')
        ->and(Settings::defaults()['url.post'])->toBe('/tin-tuc/{slug}')
        ->and(Settings::defaults()['url.product_archive'])->toBe('/san-pham')
        ->and(Settings::defaults()['url.product'])->toBe('/san-pham/{slug}')
        ->and(Settings::defaults()['url.page'])->toBe('/{slug}')
        ->and(Settings::defaults()['url.post_category'])->toBe('/chuyen-muc/{slug}')
        ->and(Settings::defaults()['url.product_category'])->toBe('/danh-muc-san-pham/{slug}')
        ->and(Settings::defaults()['url.tag'])->toBe('/tag/{slug}');
    expect(fn () => $urls->validatePattern('post', '/tin-tuc/{id}'))->toThrow(ValidationException::class)
        ->and(fn () => $urls->validatePattern('product_archive', '/admin'))->toThrow(ValidationException::class)
        ->and(fn () => $urls->validatePattern('post', '/en/news/{slug}'))->toThrow(ValidationException::class)
        ->and(fn () => $urls->normalize('/en/admin/users'))->toThrow(ValidationException::class);
});

it('keeps current URLs until an explicit atomic pattern apply and creates direct redirects', function () {
    $admin = routingAdmin();
    $service = app(ContentService::class);
    $post = $service->saveDraft($admin, 'post', ['title' => 'A post', 'slug' => 'a-post', 'layout' => 'boxed', 'body' => '<p>body</p>', 'locale' => 'vi']);
    $service->publish($admin, $post);
    $migration = app(UrlPatternMigration::class);
    $patterns = array_intersect_key(Settings::defaults(), array_flip(['url.product', 'url.post', 'url.page', 'url.post_archive', 'url.product_archive', 'url.post_category', 'url.product_category', 'url.tag']));
    $patterns['url.post'] = '/blog/{slug}';

    $dry = $migration->dryRun($patterns);
    expect($dry['collisions'])->toBe([])->and(UrlRegistry::class)->not->toBeNull();
    expect(app(UrlRegistry::class)->pathFor($post->id))->toBe('/tin-tuc/a-post');
    $migration->apply($patterns);
    expect(app(UrlRegistry::class)->pathFor($post->id))->toBe('/blog/a-post');
    $this->get('/tin-tuc/a-post')->assertRedirect('/blog/a-post');
    expect(UrlRoute::where('path', '/tin-tuc/a-post')->value('redirect_path'))->toBe('/blog/a-post');
});

it('detects cross-type collisions before any write and leaves all paths unchanged', function () {
    $admin = routingAdmin();
    $service = app(ContentService::class);
    $post = $service->saveDraft($admin, 'post', ['title' => 'Same', 'slug' => 'shared', 'layout' => 'boxed', 'body' => '<p>x</p>', 'locale' => 'vi']);
    $service->publish($admin, $post);
    $product = $service->saveDraft($admin, 'product', ['title' => 'Same', 'slug' => 'shared', 'layout' => 'boxed', 'body' => '<p>x</p>', 'price' => 10, 'locale' => 'vi']);
    $service->publish($admin, $product);
    $patterns = array_intersect_key(Settings::defaults(), array_flip(['url.product', 'url.post', 'url.page', 'url.post_archive', 'url.product_archive', 'url.post_category', 'url.product_category', 'url.tag']));
    $patterns['url.product'] = '/common/{slug}';
    $patterns['url.post'] = '/common/{slug}';
    $plan = app(UrlPatternMigration::class)->dryRun($patterns);
    expect($plan['collisions'])->not->toBeEmpty();
    expect(app(UrlRegistry::class)->pathFor($post->id))->toBe('/tin-tuc/shared')
        ->and(app(UrlRegistry::class)->pathFor($product->id))->toBe('/san-pham/shared');
});

it('renders category landing pages with published content and keeps tags noindex by default', function () {
    $admin = routingAdmin();
    $term = Term::create(['taxonomy' => 'post_category', 'name' => 'Guides', 'slug' => 'guides', 'description' => 'Helpful guides', 'noindex' => false]);
    $post = app(ContentService::class)->saveDraft($admin, 'post', ['title' => 'Published guide', 'slug' => 'guide-one', 'layout' => 'boxed', 'body' => '<p>public</p>', 'term_id' => $term->id, 'locale' => 'vi']);
    app(ContentService::class)->publish($admin, $post);
    $tag = Term::create(['taxonomy' => 'tag', 'name' => 'News', 'slug' => 'news']);
    $patterns = array_intersect_key(Settings::defaults(), array_flip(['url.product', 'url.post', 'url.page', 'url.post_archive', 'url.product_archive', 'url.post_category', 'url.product_category', 'url.tag']));
    app(UrlPatternMigration::class)->apply($patterns);
    expect(app(QueryEngine::class)->query('post', $term->id, 'latest', 'vi')->count())->toBe(1);
    $binding = DB::table('canonical_urls')->where('target_kind', 'content')->where('target_id', $post->id)->first();
    expect($binding)->not->toBeNull()->and($binding->locale)->toBe('vi')->and(UrlRoute::find($binding->route_id)->canonical)->toBeTrue();
    expect(app(UrlRegistry::class)->pathFor($post->id))->toBe('/tin-tuc/guide-one');

    $this->get('/chuyen-muc/guides')->assertOk()->assertSee('Helpful guides')->assertSee('Published guide')->assertSee('rel="canonical"', false);
    expect(app(UrlRegistry::class)->pathForTarget('tag', $tag->id, 'vi'))->toBe('/tag/news');
    $tagged = app(ContentService::class)->saveDraft($admin, 'post', ['title' => 'Tagged story', 'slug' => 'tagged-story', 'layout' => 'boxed', 'body' => 'x', 'term_ids' => [$tag->id], 'locale' => 'vi']);
    app(ContentService::class)->publish($admin, $tagged);
    app(ContentService::class)->saveDraft($admin, 'post', ['title' => 'Private tagged draft', 'slug' => 'private-tagged-draft', 'layout' => 'boxed', 'body' => 'x', 'term_ids' => [$tag->id], 'locale' => 'vi']);
    $this->get('/tag/news')->assertOk()->assertSee('Tagged story')->assertDontSee('Private tagged draft')->assertSee('noindex,follow');
    $patterns['url.tag'] = '/tag/{slug}';
    app(UrlPatternMigration::class)->apply($patterns);
    $this->get('/tag/news')->assertOk()->assertSee('Tagged story')->assertSee('noindex,follow');
    $sitemap = $this->get('/sitemap.xml')->getContent();
    expect($sitemap)->toContain('/chuyen-muc/guides')->toContain('/tin-tuc')->not->toContain('/tag/news');
});

it('redirects legacy catalog paths to canonical archive destinations without changing form endpoints', function () {
    $this->get('/catalog/post')->assertRedirect('/tin-tuc');
    $this->get('/catalog/post?utm_source=qa')->assertRedirect('/tin-tuc?utm_source=qa');
    $this->get('/catalog/product')->assertRedirect('/san-pham');
    $this->post('/forms/unknown')->assertNotFound();
});

it('keeps archive locale paths isolated and flattens old slug redirects after repeated changes', function () {
    $patterns = array_intersect_key(Settings::defaults(), array_flip(['url.product', 'url.post', 'url.page', 'url.post_archive', 'url.product_archive', 'url.post_category', 'url.product_category', 'url.tag']));
    app(UrlPatternMigration::class)->apply($patterns);
    expect(app(UrlRegistry::class)->archivePath('post', 'vi'))->toBe('/tin-tuc')
        ->and(app(UrlRegistry::class)->archivePath('post', 'en'))->toBe('/en/tin-tuc');
    $this->get('/en/tin-tuc')->assertOk()->assertSee('lang="en"', false);

    $admin = routingAdmin();
    $service = app(ContentService::class);
    $page = $service->saveDraft($admin, 'page', ['title' => 'One', 'slug' => 'one', 'layout' => 'boxed', 'body' => '<p>x</p>', 'locale' => 'vi']);
    $service->publish($admin, $page);
    foreach (['two', 'three'] as $slug) {
        $page = $service->saveDraft($admin, 'page', ['title' => 'One', 'slug' => $slug, 'layout' => 'boxed', 'body' => '<p>x</p>', 'locale' => 'vi'], $page->fresh(), $page->fresh()->lock_version);
        $service->publish($admin, $page->fresh());
    }
    expect($this->get('/one')->headers->get('Location'))->toBe(url('/three'))
        ->and($this->get('/two')->headers->get('Location'))->toBe(url('/three'));
});

it('uses hierarchical page paths after explicit apply and preserves old routes after a parent move', function () {
    $admin = routingAdmin();
    $service = app(ContentService::class);
    $parent = $service->saveDraft($admin, 'page', ['title' => 'Parent', 'slug' => 'parent', 'layout' => 'boxed', 'body' => '<p>p</p>', 'locale' => 'vi']);
    $service->publish($admin, $parent);
    $other = $service->saveDraft($admin, 'page', ['title' => 'Other', 'slug' => 'other', 'layout' => 'boxed', 'body' => '<p>o</p>', 'locale' => 'vi']);
    $service->publish($admin, $other);
    $child = $service->saveDraft($admin, 'page', ['title' => 'Child', 'slug' => 'child', 'parent_id' => $parent->id, 'layout' => 'boxed', 'body' => '<p>c</p>', 'locale' => 'vi']);
    $service->publish($admin, $child);
    $patterns = array_intersect_key(Settings::defaults(), array_flip(['url.product', 'url.post', 'url.page', 'url.post_archive', 'url.product_archive', 'url.post_category', 'url.product_category', 'url.tag']));
    $patterns['url.page_hierarchical'] = '1';
    app(UrlPatternMigration::class)->apply($patterns);
    expect(app(UrlRegistry::class)->pathFor($child->id))->toBe('/parent/child');

    $fresh = $child->fresh();
    $data = ['title' => 'Child', 'slug' => 'child', 'parent_id' => $other->id, 'layout' => 'boxed', 'body' => '<p>c</p>', 'locale' => 'vi'];
    $child = $service->saveDraft($admin, 'page', $data, $fresh, $fresh->lock_version);
    $service->publish($admin, $child->fresh());
    expect(app(UrlRegistry::class)->pathFor($child->id))->toBe('/other/child')
        ->and($this->get('/child')->headers->get('Location'))->toBe(url('/other/child'))
        ->and($this->get('/parent/child')->headers->get('Location'))->toBe(url('/other/child'));
});

it('plans URL migrations from published snapshots while slug and parent edits remain drafts', function () {
    $admin=routingAdmin();
    $content=app(ContentService::class);
    $parent=$content->saveDraft($admin,'page',['title'=>'Snapshot parent','slug'=>'snapshot-parent','layout'=>'boxed','body'=>'<p>parent</p>','locale'=>'vi']);
    $content->publish($admin,$parent);
    $other=$content->saveDraft($admin,'page',['title'=>'Draft parent','slug'=>'draft-parent','layout'=>'boxed','body'=>'<p>parent</p>','locale'=>'vi']);
    $content->publish($admin,$other);
    $child=$content->saveDraft($admin,'page',['title'=>'Snapshot child','slug'=>'snapshot-child','parent_id'=>$parent->id,'layout'=>'boxed','body'=>'<p>child</p>','locale'=>'vi']);
    $content->publish($admin,$child);
    $draft=$content->saveDraft($admin,'page',['title'=>'Snapshot child draft','slug'=>'draft-child','parent_id'=>$other->id,'layout'=>'boxed','body'=>'<p>draft</p>','locale'=>'vi'],$child->fresh(),$child->fresh()->lock_version);

    $plan=app(UrlPatternMigration::class)->dryRun(['url.page'=>'/pages/{slug}','url.page_hierarchical'=>'1']);
    $planned=collect($plan['changes'])->first(fn($change)=>$change['kind']==='content'&&$change['id']===$child->id);
    expect($draft->slug)->toBe('draft-child')
        ->and($planned['new']??null)->toBe('/pages/snapshot-parent/snapshot-child')
        ->and(app(UrlRegistry::class)->pathFor($child->id))->toBe('/snapshot-child');
});

it('reserves taxonomy routes on authorized admin saves and redirects slug edits directly', function () {
    $service = app(TaxonomyService::class);
    $term = $service->create(['taxonomy' => 'post_category', 'name' => 'Guides', 'slug' => 'guides']);
    expect(app(UrlRegistry::class)->pathForTarget('post_category', $term->id, 'vi'))->toBe('/chuyen-muc/guides');
    $service->update($term, ['taxonomy' => 'post_category', 'name' => 'Guides', 'slug' => 'how-to']);
    expect($this->get('/chuyen-muc/guides')->headers->get('Location'))->toBe(url('/chuyen-muc/how-to'));

    $tag = $service->create(['taxonomy' => 'tag', 'name' => 'News', 'slug' => 'news']);
    expect($tag->fresh()->noindex)->toBeTrue();
});

it('aborts a colliding explicit apply without changing settings or existing canonicals', function () {
    $admin = routingAdmin();
    $service = app(ContentService::class);
    $post = $service->saveDraft($admin, 'post', ['title' => 'Shared', 'slug' => 'shared', 'layout' => 'boxed', 'body' => 'x', 'locale' => 'vi']);
    $service->publish($admin, $post);
    $product = $service->saveDraft($admin, 'product', ['title' => 'Shared', 'slug' => 'shared', 'layout' => 'boxed', 'body' => 'x', 'price' => 10, 'locale' => 'vi']);
    $service->publish($admin, $product);
    $patterns = array_intersect_key(Settings::defaults(), array_flip(['url.product', 'url.post', 'url.page', 'url.post_archive', 'url.product_archive', 'url.post_category', 'url.product_category', 'url.tag']));
    $patterns['url.post'] = '/collision/{slug}';
    $patterns['url.product'] = '/collision/{slug}';
    $plan = app(UrlPatternMigration::class)->apply($patterns);
    expect($plan['collisions'])->not->toBeEmpty()
        ->and(Settings::get('url.post'))->toBeNull()
        ->and(app(UrlRegistry::class)->pathFor($post->id))->toBe('/tin-tuc/shared')
        ->and(app(UrlRegistry::class)->pathFor($product->id))->toBe('/san-pham/shared');
});
