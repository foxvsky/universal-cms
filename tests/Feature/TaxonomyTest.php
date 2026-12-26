<?php

use App\Models\{Term, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function taxAdmin(): User
{
    return User::create(['name' => 'Tax Admin', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

it('rejects taxonomy tree cycles (AC01)', function () {
    $a = Term::create(['taxonomy' => 'product_category', 'name' => 'A', 'slug' => 'a']);
    $b = Term::create(['taxonomy' => 'product_category', 'name' => 'B', 'slug' => 'b', 'parent_id' => $a->id]);
    $c = Term::create(['taxonomy' => 'product_category', 'name' => 'C', 'slug' => 'c', 'parent_id' => $b->id]);

    // direct self-parent
    expect(fn () => $a->update(['parent_id' => $a->id]))->toThrow(ValidationException::class);

    // ancestor cycle: A -> C would create loop C->B->A->C
    expect(fn () => $a->update(['parent_id' => $c->id]))->toThrow(ValidationException::class);

    // valid move is allowed
    $d = Term::create(['taxonomy' => 'product_category', 'name' => 'D', 'slug' => 'd']);
    $c->update(['parent_id' => $d->id]);
    expect($c->fresh()->parent_id)->toBe($d->id);
});

it('renders term admin pages', function () {
    $admin = taxAdmin();
    $this->actingAs($admin)->get('/admin/terms')->assertOk();
    $this->actingAs($admin)->get('/admin/terms/create')->assertOk();
});

it('refuses deleting a term that is in use (AC05)', function () {
    $admin = taxAdmin();
    $term = Term::create(['taxonomy' => 'post_category', 'name' => 'Tin', 'slug' => 'tin']);
    $svc = app(\App\Cms\Content\ContentService::class);
    $post = $svc->saveDraft($admin, 'post', [
        'title' => 'Bai viet', 'slug' => 'bai-viet', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'term_id' => $term->id,
    ]);
    $svc->publish($admin, $post);

    // In-use term must not be deleted silently.
    expect(fn () => $term->delete())->toThrow(\Illuminate\Database\QueryException::class);
    expect(Term::whereKey($term->id)->exists())->toBeTrue();
});

it('keeps primary term deterministic across publish and term-links (AC02)', function () {
    $admin = taxAdmin();
    $primary = Term::create(['taxonomy' => 'post_category', 'name' => 'Chinh', 'slug' => 'chinh']);
    $secondary = Term::create(['taxonomy' => 'post_category', 'name' => 'Phu', 'slug' => 'phu']);
    $other = Term::create(['taxonomy' => 'post_category', 'name' => 'Khac', 'slug' => 'khac']);

    $svc = app(\App\Cms\Content\ContentService::class);
    $post = $svc->saveDraft($admin, 'post', [
        'title' => 'Bai viet', 'slug' => 'bai-viet-ac02', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'term_id' => $primary->id,
        'term_ids' => [$secondary->id, $primary->id],
    ]);
    $svc->publish($admin, $post);

    $published = \App\Models\PublishedContent::where('content_id', $post->id)->firstOrFail();
    // Primary term is the explicit term_id, not an arbitrary term_ids entry.
    expect((int) $published->term_id)->toBe($primary->id);

    $linked = \Illuminate\Support\Facades\DB::table('published_term_links')
        ->where('published_content_id', $published->id)->pluck('term_id')->map(fn($v)=>(int)$v)->sort()->values()->all();
    expect($linked)->toBe(collect([$primary->id, $secondary->id])->sort()->values()->all());

    // Query by primary term returns the content; query by unrelated term does not.
    $q = app(\App\Cms\Content\QueryEngine::class);
    expect($q->query('post', $primary->id, 'latest', 'vi')->pluck('content_id')->all())->toContain($post->id)
        ->and($q->query('post', $secondary->id, 'latest', 'vi')->pluck('content_id')->all())->toContain($post->id)
        ->and($q->query('post', $other->id, 'latest', 'vi')->pluck('content_id')->all())->not->toContain($post->id);

    // Re-publish with changed primary keeps deterministic new primary.
    $post = $svc->saveDraft($admin, 'post', [
        'title' => 'Bai viet', 'slug' => 'bai-viet-ac02', 'layout' => 'boxed', 'body' => '<p>x2</p>',
        'term_id' => $secondary->id,
        'term_ids' => [$primary->id],
    ], $post->fresh(), $post->fresh()->lock_version);
    $svc->publish($admin, $post->fresh());
    $published2 = \App\Models\PublishedContent::where('content_id', $post->id)->firstOrFail();
    expect((int) $published2->term_id)->toBe($secondary->id);
});

it('uses the same taxonomy term for listing/filter and breadcrumb (AC06)', function () {
    $admin = taxAdmin();
    $root = Term::create(['taxonomy' => 'product_category', 'name' => 'Root', 'slug' => 'root']);
    $child = Term::create(['taxonomy' => 'product_category', 'name' => 'Child', 'slug' => 'child', 'parent_id' => $root->id]);
    $other = Term::create(['taxonomy' => 'post_category', 'name' => 'Other', 'slug' => 'other']);

    // Breadcrumb is driven by same taxonomy parent chain.
    $crumb = $child->breadcrumb();
    expect(array_column($crumb, 'id'))->toBe([$root->id, $child->id])
        ->and(array_column($crumb, 'taxonomy'))->each->toBe('product_category');

    // Listing/filter uses the same term.
    $svc = app(\App\Cms\Content\ContentService::class);
    $in = $svc->saveDraft($admin, 'product', [
        'title' => 'In', 'slug' => 'in', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'term_id' => $child->id, 'price' => 100,
    ]);
    $svc->publish($admin, $in);
    $out = $svc->saveDraft($admin, 'product', [
        'title' => 'Out', 'slug' => 'out', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'term_id' => $other->id, 'price' => 100,
    ]);
    $svc->publish($admin, $out);

    $ids = app(\App\Cms\Content\QueryEngine::class)->query('product', $child->id, 'latest', 'vi')->pluck('content_id')->all();
    expect($ids)->toContain($in->id)->not->toContain($out->id);
});
