<?php

use App\Cms\Content\{ContentService, QueryEngine};
use App\Models\{PublishedContent, User};
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

function relActor(): User
{
    return User::create(['name' => 'Rel Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

function publishTyped(ContentService $svc, User $actor, string $type, string $title, string $slug, array $extra = []): \App\Models\Content
{
    $payload = array_merge([
        'title' => $title,
        'slug' => $slug,
        'layout' => 'boxed',
        'body' => '<p>' . e($title) . '</p>',
        'featured' => false,
        'noindex' => false,
    ], $extra);
    $c = $svc->saveDraft($actor, $type, $payload);
    $svc->publish($actor, $c);
    return $c->fresh();
}

it('shows only published related targets and excludes hidden/draft/self (AC03)', function () {
    $actor = relActor();
    $svc = app(ContentService::class);

    $published = publishTyped($svc, $actor, 'post', 'Published', 'published');
    $draft = $svc->saveDraft($actor, 'post', ['title' => 'Draft', 'slug' => 'draft', 'layout' => 'boxed', 'body' => '<p>d</p>']);
    $hidden = publishTyped($svc, $actor, 'post', 'Hidden', 'hidden');
    $svc->setPrivate($actor, $hidden);

    $owner = publishTyped($svc, $actor, 'page', 'Owner', 'owner', [
        'related_ids' => [$published->id, $draft->id, $hidden->id],
    ]);

    $ownerPublished = PublishedContent::where('content_id', $owner->id)->firstOrFail();
    $related = app(QueryEngine::class)->related($ownerPublished);

    expect($related->pluck('content_id')->all())->toBe([$published->id]);
});

it('resolves cross-type related content and dedupes/excludes self (AC04)', function () {
    $actor = relActor();
    $svc = app(ContentService::class);

    $post = publishTyped($svc, $actor, 'post', 'Post', 'post-rel');
    $product = publishTyped($svc, $actor, 'product', 'Product', 'product-rel', ['price' => 1000]);
    $page = publishTyped($svc, $actor, 'page', 'Page', 'page-rel');

    // Owner is a product relating to post + page (cross-type).
    $owner = publishTyped($svc, $actor, 'product', 'Owner Product', 'owner-product', [
        'price' => 2000,
        'related_ids' => [$post->id, $page->id, $product->id],
    ]);

    $ownerPublished = PublishedContent::where('content_id', $owner->id)->firstOrFail();
    $related = app(QueryEngine::class)->related($ownerPublished);

    expect($related->pluck('type')->all())->toBe(['post', 'page', 'product'])
        ->and($related->pluck('content_id')->all())->toBe([$post->id, $page->id, $product->id]);

    // Defensive dedupe/self-exclusion at query layer.
    $ownerPublished->snapshot = array_merge($ownerPublished->snapshot ?? [], [
        'related_ids' => [$post->id, $post->id, $owner->id, $page->id],
    ]);
    $related2 = app(QueryEngine::class)->related($ownerPublished);
    expect($related2->pluck('content_id')->all())->toBe([$post->id, $page->id]);
});
