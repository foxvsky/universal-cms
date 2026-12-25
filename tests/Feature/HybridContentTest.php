<?php

use App\Cms\Content\{ContentDetails, ContentService, HybridAudit};
use App\Models\{Content, ContentType, FieldDefinition, PublishedContent, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function hybridActor(): User
{
    return User::create(['name' => 'Hybrid fixture', 'email' => uniqid().'@example.test',
        'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

function hybridDraft(string $title, array $extra = []): array
{
    return $extra + ['title' => $title, 'slug' => Str::slug($title), 'layout' => 'boxed', 'body' => '<p>Draft body</p>'];
}

it('stores each type in exactly one detail table and hydrates edit forms', function () {
    $actor = hybridActor();
    $svc = app(ContentService::class);
    ContentType::create(['key' => 'service', 'name' => 'Service', 'pattern' => '/services/{slug}', 'enabled' => true]);
    FieldDefinition::create(['content_type' => 'service', 'key' => 'capacity', 'label' => 'Capacity', 'field_type' => 'number', 'is_public' => true]);
    foreach (['product' => 'products', 'post' => 'posts', 'page' => 'pages', 'service' => 'custom_entries'] as $type => $table) {
        $extra = match ($type) {
            'product' => ['sku' => 'SKU-01', 'price' => 150000],
            'service' => ['custom_fields' => ['capacity' => 20]],
            default => [],
        };
        $record = $svc->saveDraft($actor, $type, hybridDraft($type, $extra));
        $this->assertDatabaseHas($table, ['content_id' => $record->id, 'body' => '<p>Draft body</p>']);
        $this->assertDatabaseHas('contents', ['id' => $record->id, 'body' => null, 'sku' => null]);
        $form = app(ContentDetails::class)->formData($record, $record->attributesToArray());
        expect($form['body'])->toBe('<p>Draft body</p>');
        if ($type === 'product') expect($form['sku'])->toBe('SKU-01');
        if ($type === 'service') expect($form['custom_fields']['capacity'])->toBe(20);
    }
    $this->artisan('cms:hybrid:audit')->assertExitCode(0);
});

it('uses product table price and SKU while keeping the public projection isolated', function () {
    $actor = hybridActor();
    $svc = app(ContentService::class);
    $record = $svc->saveDraft($actor, 'product', hybridDraft('One', ['sku' => 'ONE', 'price' => 100]));
    $svc->publish($actor, $record);
    $first = $record->revisions()->firstOrFail();
    DB::table('contents')->where('id', $record->id)->update(['price' => 999, 'body' => 'legacy']);
    $record = $svc->saveDraft($actor, 'product', hybridDraft('One updated', ['sku' => 'ONE', 'price' => 200]), $record, $record->lock_version);
    expect($record->product()->firstOrFail()->price)->toBe('200.0000');
    expect(PublishedContent::firstOrFail()->price)->toBe('100.0000');
    $svc->publish($actor, $record);
    expect(PublishedContent::firstOrFail()->price)->toBe('200.0000');
    expect(fn () => $svc->saveDraft($actor, 'product', hybridDraft('Duplicate', ['sku' => 'ONE'])))->toThrow(ValidationException::class);
    $restored = $svc->restore($actor, $record, $first->id);
    expect($restored->product()->firstOrFail()->price)->toBe('100.0000');
    expect(PublishedContent::firstOrFail()->price)->toBe('200.0000');
    $this->assertDatabaseHas('contents', ['id' => $record->id, 'price' => 999, 'body' => 'legacy']);
});

it('backfills untouched legacy rows without changing identities or overwriting newer details', function () {
    $id = DB::table('contents')->insertGetId(['uuid' => (string) Str::uuid(), 'type' => 'product',
        'title' => 'Legacy', 'slug' => 'legacy', 'body' => '<p>Legacy</p>', 'sku' => 'LEGACY', 'price' => 99,
        'layout' => 'full', 'custom_fields' => json_encode(['legacy' => 'value']), 'created_at' => now(), 'updated_at' => now()]);
    $migration = require database_path('migrations/2026_01_03_000002_backfill_content_details.php');
    $migration->up();
    $row = Content::findOrFail($id)->product()->firstOrFail();
    expect($row->body)->toBe('<p>Legacy</p>');
    expect($row->custom_fields)->toBe(['legacy' => 'value']);
    expect($row->price)->toBe('99.0000');
    $row->update(['body' => 'New detail']);
    $migration->up();
    expect($row->fresh()->body)->toBe('New detail');
    $this->assertDatabaseHas('contents', ['id' => $id, 'body' => '<p>Legacy</p>']);
});

it('detects missing and wrong subtype records', function () {
    $record = app(ContentService::class)->saveDraft(hybridActor(), 'page', hybridDraft('Page'));
    DB::table('pages')->where('content_id', $record->id)->delete();
    DB::table('posts')->insert(['content_id' => $record->id]);
    $report = app(HybridAudit::class)->report();
    expect($report['pages']['missing'])->toBe(1);
    expect($report['posts']['unexpected'])->toBe(1);
    $this->artisan('cms:hybrid:audit')->assertExitCode(1);
});

it('rolls back identity edits when an existing detail is missing', function () {
    $actor = hybridActor();
    $svc = app(ContentService::class);
    $record = $svc->saveDraft($actor, 'page', hybridDraft('Original'));
    DB::table('pages')->where('content_id', $record->id)->delete();
    expect(fn () => $svc->saveDraft($actor, 'page', hybridDraft('Must not save'), $record, $record->lock_version))
        ->toThrow(\Illuminate\Database\Eloquent\ModelNotFoundException::class);
    expect($record->fresh()->title)->toBe('Original');
    expect($record->revisions()->count())->toBe(1);
});
