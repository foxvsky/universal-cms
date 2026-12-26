<?php

use App\Cms\Content\{ContentService, FieldEngine, QueryEngine};
use App\Models\{FieldDefinition, Media, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function fieldActor(string $role = 'super_admin'): User
{
    return User::create(['name' => 'Field Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => $role, 'active' => true]);
}

function makeField(string $type, string $key, string $fieldType, array $extra = []): FieldDefinition
{
    return FieldDefinition::create(array_merge([
        'content_type' => $type,
        'key' => $key,
        'label' => ucfirst($key),
        'field_type' => $fieldType,
        'choices' => null,
        'required' => false,
        'is_public' => true,
        'sort' => 0,
    ], $extra));
}

function publishPageWithFields(ContentService $svc, User $actor, string $title, string $slug, array $customFields): \App\Models\Content
{
    $c = $svc->saveDraft($actor, 'page', [
        'title' => $title,
        'slug' => $slug,
        'layout' => 'boxed',
        'body' => '<p>' . e($title) . '</p>',
        'featured' => false,
        'noindex' => false,
        'custom_fields' => $customFields,
    ]);
    $svc->publish($actor, $c);
    return $c->fresh();
}

it('rejects unknown custom field keys (AC04 input side)', function () {
    $actor = fieldActor();
    $svc = app(ContentService::class);
    makeField('page', 'price_note', 'text');

    expect(fn () => $svc->saveDraft($actor, 'page', [
        'title' => 'Bad',
        'slug' => 'bad',
        'layout' => 'boxed',
        'body' => '<p>x</p>',
        'custom_fields' => ['price_note' => 'ok', 'hack' => 'x'],
    ]))->toThrow(ValidationException::class);
});

it('validates media field as stable ID and rejects private media binding (AC03/AC06)', function () {
    $actor = fieldActor();
    $svc = app(ContentService::class);
    Storage::fake('local');
    makeField('page', 'hero_ref', 'media');

    // public media is accepted
    $img = imagecreatetruecolor(10, 10); ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
    $uuid = (string) \Illuminate\Support\Str::uuid();
    Storage::disk('local')->put("media/{$uuid}/v1/original.png", $bytes);
    $public = Media::create(['uuid'=>$uuid,'name'=>'p.png','disk'=>'local','path'=>"media/{$uuid}/v1/original.png",'mime'=>'image/png','width'=>10,'height'=>10,'size'=>strlen($bytes),'sha256'=>hash('sha256',$bytes),'version'=>1,'is_private'=>false,'status'=>'ready']);
    $c = $svc->saveDraft($actor, 'page', [
        'title' => 'Media ok', 'slug' => 'media-ok', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'custom_fields' => ['hero_ref' => $public->id],
    ]);
    $snapshot = $c->revisions()->latest('id')->value('snapshot');
    expect($snapshot['custom_fields'] ?? [])->toMatchArray(['hero_ref' => $public->id]);

    // private media is rejected (no private field binding)
    $uuid2 = (string) \Illuminate\Support\Str::uuid();
    Storage::disk('local')->put("media/{$uuid2}/v1/original.png", $bytes);
    $private = Media::create(['uuid'=>$uuid2,'name'=>'priv.png','disk'=>'local','path'=>"media/{$uuid2}/v1/original.png",'mime'=>'image/png','width'=>10,'height'=>10,'size'=>strlen($bytes),'sha256'=>hash('sha256',$bytes),'version'=>1,'is_private'=>true,'status'=>'ready','owner_id'=>$actor->id]);
    expect(fn () => $svc->saveDraft($actor, 'page', [
        'title' => 'Media bad', 'slug' => 'media-bad', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'custom_fields' => ['hero_ref' => $private->id],
    ]))->toThrow(ValidationException::class);
});

it('filters numeric ranges numerically, not lexicographically (AC01)', function () {
    $actor = fieldActor();
    $svc = app(ContentService::class);
    makeField('page', 'weight', 'number');

    publishPageWithFields($svc, $actor, 'W2', 'w2', ['weight' => 2]);
    publishPageWithFields($svc, $actor, 'W10', 'w10', ['weight' => 10]);
    publishPageWithFields($svc, $actor, 'W100', 'w100', ['weight' => 100]);

    $q = app(QueryEngine::class);
    $min10 = $q->query('page', null, 'latest', 'vi', ['weight' => ['min' => 10]])->pluck('title')->all();
    $range = $q->query('page', null, 'latest', 'vi', ['weight' => ['min' => 10, 'max' => 50]])->pluck('title')->all();
    $eq = $q->query('page', null, 'latest', 'vi', ['weight' => 100])->pluck('title')->all();

    expect($min10)->toContain('W10', 'W100')->not->toContain('W2')
        ->and($range)->toContain('W10')->not->toContain('W2', 'W100')
        ->and($eq)->toBe(['W100']);
});

it('rejects unknown field keys and unknown operators in query filters (AC04)', function () {
    makeField('page', 'weight', 'number');
    makeField('page', 'color', 'text');
    $q = app(QueryEngine::class);

    // unknown key
    expect(fn () => $q->query('page', null, 'latest', 'vi', ['nope' => 'x'])->get())->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    // unknown operator for numeric
    expect(fn () => $q->query('page', null, 'latest', 'vi', ['weight' => ['gt' => 1]])->get())->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    // array operator on non-numeric field
    expect(fn () => $q->query('page', null, 'latest', 'vi', ['color' => ['min' => 'a']])->get())->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    // private/non-public field is not filterable
    makeField('page', 'secret', 'text', ['is_public' => false]);
    expect(fn () => $q->query('page', null, 'latest', 'vi', ['secret' => 'x'])->get())->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});

it('preserves custom field values across revisions, restore, and locale siblings (AC05)', function () {
    $actor = fieldActor();
    $svc = app(ContentService::class);
    makeField('page', 'weight', 'number');
    makeField('page', 'color', 'text');

    $group = (string) \Illuminate\Support\Str::uuid();
    $vi = $svc->saveDraft($actor, 'page', [
        'title' => 'VI v1', 'slug' => 'vi-v1', 'layout' => 'boxed', 'body' => '<p>vi</p>',
        'locale' => 'vi', 'translation_group' => $group,
        'custom_fields' => ['weight' => 10, 'color' => 'red'],
    ]);
    $viRevision1 = $vi->revisions()->latest('id')->first();

    // Update VI with different custom field values (new revision).
    $vi = $svc->saveDraft($actor, 'page', [
        'title' => 'VI v2', 'slug' => 'vi-v1', 'layout' => 'boxed', 'body' => '<p>vi2</p>',
        'locale' => 'vi', 'translation_group' => $group,
        'custom_fields' => ['weight' => 20, 'color' => 'blue'],
    ], $vi, $vi->lock_version);
    $viV2Snapshot = $vi->fresh()->revisions()->latest('id')->value('snapshot');
    expect($viV2Snapshot['custom_fields'])->toMatchArray(['weight' => 20, 'color' => 'blue']);

    // Restore revision 1: custom fields must go back to v1 values.
    $restored = $svc->restore($actor, $vi->fresh(), $viRevision1->id);
    $restoredSnapshot = $restored->fresh()->revisions()->latest('id')->value('snapshot');
    expect($restoredSnapshot['custom_fields'])->toMatchArray(['weight' => 10, 'color' => 'red']);

    // EN sibling in same translation group keeps its own independent values.
    $en = $svc->saveDraft($actor, 'page', [
        'title' => 'EN v1', 'slug' => 'en-v1', 'layout' => 'boxed', 'body' => '<p>en</p>',
        'locale' => 'en', 'translation_group' => $group,
        'custom_fields' => ['weight' => 99, 'color' => 'green'],
    ]);
    $enSnapshot = $en->revisions()->latest('id')->value('snapshot');
    $viAfterEn = $restored->fresh()->revisions()->latest('id')->value('snapshot');
    expect($enSnapshot['custom_fields'])->toMatchArray(['weight' => 99, 'color' => 'green'])
        ->and($viAfterEn['custom_fields'])->toMatchArray(['weight' => 10, 'color' => 'red']);
});

it('enforces required conditional validation (AC02)', function () {
    $actor = fieldActor();
    $svc = app(ContentService::class);

    makeField('page', 'mode', 'select', ['choices' => ['simple' => 'Simple', 'advanced' => 'Advanced']]);
    makeField('page', 'details', 'text', [
        'required' => false,
        'conditions' => ['required_when' => ['field' => 'mode', 'operator' => 'equals', 'value' => 'advanced']],
    ]);

    // Condition not met => details may be omitted.
    $ok = $svc->saveDraft($actor, 'page', [
        'title' => 'Simple', 'slug' => 'simple', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'custom_fields' => ['mode' => 'simple'],
    ]);
    expect($ok)->not->toBeNull();

    // Condition met => details required.
    expect(fn () => $svc->saveDraft($actor, 'page', [
        'title' => 'Advanced missing', 'slug' => 'advanced-missing', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'custom_fields' => ['mode' => 'advanced'],
    ]))->toThrow(ValidationException::class);

    // Condition met + details provided => accepted.
    $ok2 = $svc->saveDraft($actor, 'page', [
        'title' => 'Advanced ok', 'slug' => 'advanced-ok', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'custom_fields' => ['mode' => 'advanced', 'details' => 'filled'],
    ]);
    $snapshot = $ok2->revisions()->latest('id')->value('snapshot');
    expect($snapshot['custom_fields'])->toMatchArray(['mode' => 'advanced', 'details' => 'filled']);
});

it('applies default values when custom field input is missing (F19)', function () {
    $actor = fieldActor();
    $svc = app(ContentService::class);
    makeField('page', 'tone', 'text', ['default_value' => 'neutral']);
    makeField('page', 'qty', 'number', ['default_value' => '5']);

    $c = $svc->saveDraft($actor, 'page', [
        'title' => 'Defaults', 'slug' => 'defaults', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'custom_fields' => [], // missing both
    ]);
    $snapshot = $c->revisions()->latest('id')->value('snapshot');
    expect($snapshot['custom_fields']['tone'] ?? null)->toBe('neutral')
        ->and((float) ($snapshot['custom_fields']['qty'] ?? 0))->toBe(5.0);

    // Explicit value overrides default.
    $c2 = $svc->saveDraft($actor, 'page', [
        'title' => 'Defaults 2', 'slug' => 'defaults-2', 'layout' => 'boxed', 'body' => '<p>x</p>',
        'custom_fields' => ['tone' => 'bold'],
    ]);
    $snapshot2 = $c2->revisions()->latest('id')->value('snapshot');
    expect($snapshot2['custom_fields']['tone'] ?? null)->toBe('bold');
});

it('rejects filtering by a non-filterable public field (F21)', function () {
    makeField('page', 'internal_note', 'text', ['is_public' => true, 'is_filterable' => false]);
    $q = app(QueryEngine::class);
    expect(fn () => $q->query('page', null, 'latest', 'vi', ['internal_note' => 'x'])->get())
        ->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});
