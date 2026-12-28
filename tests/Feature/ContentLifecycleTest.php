<?php
use App\Cms\Content\ContentService;
use App\Models\{Content, PublishedContent, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function contentLifecycleActor(): User
{
    return User::create(['name' => 'Lifecycle Actor', 'email' => uniqid().'@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

function lifecycleDraft(string $title, string $slug): array
{
    return ['title' => $title, 'slug' => $slug, 'layout' => 'boxed', 'body' => '<p>' . $title . '</p>', 'featured' => false, 'noindex' => false];
}
function publishedPage(ContentService $svc, User $actor, string $title, string $slug): Content
{
    $c = $svc->saveDraft($actor, 'page', lifecycleDraft($title, $slug));
    $svc->publish($actor, $c);
    return $c->fresh();
}

it('runs review -> approve -> publish and rejects approving a plain draft', function () {
    $actor = contentLifecycleActor();
    $svc = app(ContentService::class);
    $c = $svc->saveDraft($actor, 'page', lifecycleDraft('Duyệt', 'duyet'));
    expect(fn () => $svc->approve($actor, $c))->toThrow(ValidationException::class);
    $svc->submit($actor, $c);
    expect($c->fresh()->workflow)->toBe('review');
    $svc->approve($actor, $c);
    expect($c->fresh()->workflow)->toBe('approved');
    $svc->publish($actor, $c);
    $this->get('/duyet')->assertOk()->assertSee('Duyệt');
});

it('archive, private and trash each remove the public page; trash can be restored', function () {
    $actor = contentLifecycleActor();
    $svc = app(ContentService::class);
    $arch = publishedPage($svc, $actor, 'Lưu trữ', 'luu-tru');
    $priv = publishedPage($svc, $actor, 'Riêng tư', 'rieng-tu');
    $trashed = publishedPage($svc, $actor, 'Thùng rác', 'thung-rac');

    $svc->archive($actor, $arch);
    $this->get('/luu-tru')->assertNotFound();
    expect(fn () => $svc->publish($actor, $arch))->toThrow(ValidationException::class);

    $svc->setPrivate($actor, $priv);
    $this->get('/rieng-tu')->assertNotFound();

    $svc->trash($actor, $trashed);
    $this->get('/thung-rac')->assertNotFound();
    $svc->restoreFromTrash($actor, $trashed);
    expect($trashed->fresh()->workflow)->toBe('draft');
    $svc->publish($actor, $trashed->fresh());
    $this->get('/thung-rac')->assertOk();
});

it('scheduled unpublish fires once and is idempotent', function () {
    $actor = contentLifecycleActor();
    $svc = app(ContentService::class);
    $c = publishedPage($svc, $actor, 'Hạn chế', 'han-che');
    $this->get('/han-che')->assertOk();
    $svc->scheduleUnpublish($actor, $c, now()->addHour()->toDateTimeString());
    expect($svc->executeScheduledUnpublish($actor, $c))->toBeFalse(); // not due yet
    $this->travel(2)->hours();
    expect($svc->executeScheduledUnpublish($actor, $c))->toBeTrue();
    $this->get('/han-che')->assertNotFound();
    expect($svc->executeScheduledUnpublish($actor, $c->fresh()))->toBeFalse(); // idempotent
});

it('preview grant shows the draft revision, expires, and rejects bad tokens', function () {
    $actor = contentLifecycleActor();
    $svc = app(ContentService::class);
    $c = publishedPage($svc, $actor, 'Bản cũ', 'ban-cu');
    $svc->saveDraft($actor, 'page', lifecycleDraft('Bản nháp mới', 'ban-cu'), $c, $c->lock_version);
    $grant = $svc->createPreviewGrant($actor, $c->fresh(), 30);
    $this->get($grant['url'])->assertOk()->assertSee('Bản nháp mới')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
    $this->get('/ban-cu')->assertOk()->assertSee('Bản cũ')->assertDontSee('Bản nháp mới');
    $this->get('/preview/invalid-token-value-123456')->assertNotFound();
    $this->travel(31)->minutes();
    $this->get($grant['url'])->assertNotFound();
});

it('revision compare reports only changed fields', function () {
    $actor = contentLifecycleActor();
    $svc = app(ContentService::class);
    $c = $svc->saveDraft($actor, 'page', lifecycleDraft('Một', 'mot'));
    $r1 = $c->revisions()->first();
    $svc->saveDraft($actor, 'page', lifecycleDraft('Hai', 'mot'), $c, $c->lock_version);
    $r2 = $c->fresh()->revisions()->orderByDesc('revision_no')->first();
    $diff = $svc->compareRevisions($c, $r1->id, $r2->id);
    expect($diff)->toHaveKey('title')
        ->and($diff['title'])->toBe(['from' => 'Một', 'to' => 'Hai'])
        ->and($diff)->not->toHaveKey('layout');
});

it('autosave is a no-op for unchanged data and saves changed data', function () {
    $actor = contentLifecycleActor();
    $svc = app(ContentService::class);
    $c = $svc->saveDraft($actor, 'page', lifecycleDraft('Autosave', 'autosave'));
    $revCount = $c->revisions()->count();
    $same = $svc->autosave($actor, $c, lifecycleDraft('Autosave', 'autosave'), $c->lock_version);
    expect($same->lock_version)->toBe($c->lock_version)
        ->and($c->fresh()->revisions()->count())->toBe($revCount);
    $changed = $svc->autosave($actor, $c->fresh(), lifecycleDraft('Autosave 2', 'autosave'), $c->lock_version);
    expect($changed->lock_version)->toBe($c->lock_version + 1);
});

it('concurrent edits with a stale version conflict', function () {
    $actor = contentLifecycleActor();
    $other = contentLifecycleActor();
    $svc = app(ContentService::class);
    $c = $svc->saveDraft($actor, 'page', lifecycleDraft('Đồng thời', 'dong-thoi'));
    $svc->saveDraft($actor, 'page', lifecycleDraft('Người A', 'dong-thoi'), $c, $c->lock_version);
    expect(fn () => $svc->saveDraft($other, 'page', lifecycleDraft('Người B', 'dong-thoi'), $c, 1))->toThrow(ValidationException::class);
});

it('locale siblings are independent', function () {
    $actor = contentLifecycleActor();
    $svc = app(ContentService::class);
    $group = (string) \Illuminate\Support\Str::uuid();
    $vi = $svc->saveDraft($actor, 'page', lifecycleDraft('Tiếng Việt', 'tieng-viet') + ['locale' => 'vi', 'translation_group' => $group]);
    $svc->publish($actor, $vi);
    $en = $svc->saveDraft($actor, 'page', lifecycleDraft('English', 'english') + ['locale' => 'en', 'translation_group' => $group]);
    $svc->publish($actor, $en);
    $svc->saveDraft($actor, 'page', lifecycleDraft('English EDITED', 'english'), $en, $en->lock_version);
    $this->get('/tieng-viet')->assertOk()->assertSee('Tiếng Việt');
    $this->get('/en/english')->assertOk()->assertSee('English')->assertDontSee('English EDITED');
    $svc->unpublish($actor, $en->fresh());
    $this->get('/en/english')->assertNotFound();
    $this->get('/tieng-viet')->assertOk();
});

it('revision restore reproduces the old content when republished', function () {
    $actor = contentLifecycleActor();
    $svc = app(ContentService::class);
    $c = publishedPage($svc, $actor, 'Gốc', 'goc');
    $first = $c->revisions()->orderBy('revision_no')->first();
    $svc->saveDraft($actor, 'page', lifecycleDraft('Đã sửa', 'goc'), $c, $c->lock_version);
    $svc->publish($actor, $c->fresh());
    $this->get('/goc')->assertSee('Đã sửa');
    $svc->restore($actor, $c->fresh(), $first->id);
    $svc->publish($actor, $c->fresh());
    $this->get('/goc')->assertSee('Gốc')->assertDontSee('Đã sửa');
    expect(PublishedContent::where('content_id', $c->id)->first()->title)->toBe('Gốc');
});

it('preserves first publication date and advances dateModified on republish', function () {
    $actor = contentLifecycleActor();
    $svc = app(ContentService::class);
    $this->travelTo(now()->startOfSecond());
    $c = $svc->saveDraft($actor, 'post', lifecycleDraft('First version', 'publication-dates'));
    $svc->publish($actor, $c);
    $first = PublishedContent::where('content_id', $c->id)->firstOrFail();
    $publishedAt = $first->published_at->toAtomString();
    $modifiedAt = $first->updated_at->toAtomString();

    $this->travel(3)->minutes();
    $svc->saveDraft($actor, 'post', lifecycleDraft('Updated version', 'publication-dates'), $c->fresh(), $c->fresh()->lock_version);
    $svc->publish($actor, $c->fresh());
    $republished = PublishedContent::where('content_id', $c->id)->firstOrFail();

    expect($republished->published_at->toAtomString())->toBe($publishedAt)
        ->and($republished->updated_at->toAtomString())->toBeGreaterThan($modifiedAt)
        ->and($republished->updated_at->toAtomString())->not->toBe($publishedAt);
});
