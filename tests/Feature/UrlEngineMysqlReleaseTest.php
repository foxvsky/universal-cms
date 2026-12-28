<?php

use App\Cms\Content\ContentService;
use App\Cms\Core\Settings;
use App\Cms\Routing\UrlPatternMigration;
use App\Cms\Routing\UrlRegistry;
use App\Models\{Content, PublishedContent, User, UrlRoute};
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

beforeEach(function () {
    if (DB::connection()->getDriverName() !== 'mysql') {
        $this->markTestSkipped('Run only against an isolated MySQL 8 test database.');
    }
});

it('rehearses snapshots, hierarchy redirects, collision rejection and atomic URL migration on isolated MySQL', function () {
    $token = strtolower(bin2hex(random_bytes(3)));
    $actor = User::create(['name' => 'Isolated MySQL QA', 'email' => 'rc2-url-qa-'.$token.'@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
    $content = app(ContentService::class);
    $urls = app(UrlRegistry::class);
    $migration = app(UrlPatternMigration::class);

    $post = $content->saveDraft($actor, 'post', ['title' => 'Published QA story', 'slug' => 'qa-release-post-'.$token, 'layout' => 'boxed', 'body' => '<p>Published QA story.</p>', 'locale' => 'vi']);
    $content->publish($actor, $post);
    $product = $content->saveDraft($actor, 'product', ['title' => 'Published QA product', 'slug' => 'qa-release-product-'.$token, 'layout' => 'boxed', 'body' => '<p>Published QA product.</p>', 'price' => 10, 'locale' => 'vi']);
    $content->publish($actor, $product);
    $publishedSlug = $post->slug;
    $draftSlug = 'qa-route-draft-'.$token;
    $oldPath = $urls->pathFor($post->id);
    $publishedTitle = PublishedContent::where('content_id', $post->id)->value('title');
    $edited = $content->saveDraft($actor, 'post', [
        'title' => '[QA Route] Draft-only title', 'slug' => $draftSlug,
        'layout' => 'boxed', 'body' => '<p>Draft-only body for isolated URL rehearsal.</p>', 'locale' => 'vi',
    ], $post, $post->lock_version);
    expect(PublishedContent::where('content_id', $post->id)->value('title'))->toBe($publishedTitle)
        ->and($urls->pathFor($post->id))->toBe($oldPath);
    $draftPlan=$migration->dryRun(['url.post'=>'/qa-draft-check/{slug}']);
    expect(collect($draftPlan['changes'])->first(fn($change)=>$change['kind']==='content'&&$change['id']===$post->id)['new']??null)
        ->toBe('/qa-draft-check/'.$publishedSlug);
    $this->get($oldPath)->assertOk()->assertDontSee('[QA Route] Draft-only title');
    $content->publish($actor, $edited->fresh());
    $postPath = $urls->pathFor($post->id);
    $this->get($oldPath)->assertStatus(301)->assertRedirect($postPath);
    expect(UrlRoute::where('path', $oldPath)->value('redirect_path'))->toBe($postPath);

    $parent = $content->saveDraft($actor, 'page', ['title' => 'QA Parent A', 'slug' => "qa-parent-a-{$token}", 'layout' => 'boxed', 'body' => '<p>parent</p>', 'locale' => 'vi']);
    $content->publish($actor, $parent);
    $otherParent = $content->saveDraft($actor, 'page', ['title' => 'QA Parent B', 'slug' => "qa-parent-b-{$token}", 'layout' => 'boxed', 'body' => '<p>parent</p>', 'locale' => 'vi']);
    $content->publish($actor, $otherParent);
    $child = $content->saveDraft($actor, 'page', ['title' => 'QA Child', 'slug' => "qa-child-{$token}", 'parent_id' => $parent->id, 'layout' => 'boxed', 'body' => '<p>child</p>', 'locale' => 'vi']);
    $content->publish($actor, $child);
    $rootChildPath = $urls->pathFor($child->id);

    $patterns = array_intersect_key(Settings::defaults(), array_flip([
        'url.product', 'url.post', 'url.page', 'url.post_archive', 'url.product_archive',
        'url.post_category', 'url.product_category', 'url.tag',
    ]));
    $patterns['url.post'] = '/qa-news/{slug}';
    $patterns['url.post_archive'] = '/qa-news';
    $patterns['url.product'] = '/qa-products/{slug}';
    $patterns['url.product_archive'] = '/qa-products';
    $patterns['url.post_category'] = '/qa-topics/{slug}';
    $patterns['url.product_category'] = '/qa-collections/{slug}';
    $patterns['url.page_hierarchical'] = '1';

    $colliding = $patterns;
    $colliding['url.product_archive'] = '/tin-tuc';
    $beforeProductPath = $urls->pathFor($product->id);
    $collisionPlan = $migration->dryRun($colliding);
    expect($collisionPlan['collisions'])->not->toBeEmpty()
        ->and($urls->pathFor($post->id))->toBe('/tin-tuc/'.$draftSlug)
        ->and($urls->pathFor($product->id))->toBe($beforeProductPath)
        ->and(Settings::get('url.post'))->toBeNull();

    $plan = $migration->apply($patterns);
    expect($plan['collisions'])->toBeEmpty()
        ->and($urls->pathFor($post->id))->toBe('/qa-news/'.$draftSlug)
        ->and($urls->pathFor($product->id))->toBe('/qa-products/'.$product->slug)
        ->and($urls->pathFor($child->id))->toBe("/{$parent->slug}/{$child->slug}");
    $this->get('/tin-tuc')->assertStatus(301)->assertRedirect('/qa-news');
    $this->get('/tin-tuc?utm_source=url-release')->assertStatus(301)->assertRedirect('/qa-news?utm_source=url-release');
    $this->get('/tin-tuc/'.$draftSlug)->assertStatus(301)->assertRedirect('/qa-news/'.$draftSlug);
    $this->get('/qa-news/'.$draftSlug)->assertOk()->assertSee('[QA Route] Draft-only title');
    $this->get($rootChildPath)->assertStatus(301)->assertRedirect("/{$parent->slug}/{$child->slug}");

    $child = $content->saveDraft($actor, 'page', [
        'title' => 'QA Child', 'slug' => $child->slug, 'parent_id' => $otherParent->id,
        'layout' => 'boxed', 'body' => '<p>child moved</p>', 'locale' => 'vi',
    ], $child->fresh(), $child->fresh()->lock_version);
    $pendingHierarchy=$migration->dryRun(['url.page_hierarchical'=>'1']);
    expect(collect($pendingHierarchy['changes'])->first(fn($change)=>$change['kind']==='content'&&$change['id']===$child->id)['new']??null)
        ->toBe("/{$parent->slug}/{$child->slug}");
    $content->publish($actor, $child->fresh());
    $newChildPath = "/{$otherParent->slug}/{$child->slug}";
    expect($urls->pathFor($child->id))->toBe($newChildPath);
    $this->get($rootChildPath)->assertStatus(301)->assertRedirect($newChildPath);
    $this->get("/{$parent->slug}/{$child->slug}")->assertStatus(301)->assertRedirect($newChildPath);
    $this->get($newChildPath)->assertOk()->assertSee('QA Child');
});
