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
