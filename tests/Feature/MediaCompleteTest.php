<?php
use App\Cms\Media\{MediaManager, MediaUrl};
use App\Models\{Content, Media, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http, Storage};
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function completePng(int $w = 20, int $h = 20): string
{
    $img = imagecreatetruecolor($w, $h);
    ob_start(); imagepng($img); $b = ob_get_clean(); imagedestroy($img);
    return $b;
}
function completeActor(string $role = 'super_admin'): User
{
    return User::create(['name' => 'Complete Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => $role, 'active' => true]);
}
function putStaged(User $u, string $relative, string $bytes): string
{
    Storage::disk('local')->put("staged/{$u->id}/{$relative}", $bytes);
    return "staged/{$u->id}/{$relative}";
}

it('batch upload keeps the original filename as metadata with a safe storage path', function () {
    Storage::fake('local');
    $actor = completeActor();
    $manager = app(MediaManager::class);
    $staged = putStaged($actor, 'ảnh đẹp (1).png', completePng());
    $out = $manager->ingestMany($actor, [$staged], null, false, null, [$staged => 'ảnh đẹp (1).png']);
    $media = Media::findOrFail($out['created'][0]);
    expect($media->name)->toBe('ảnh đẹp (1).png')
        ->and($media->path)->toMatch('~^media/[a-f0-9-]+/v1/original\.png$~')
        ->and(Storage::disk('local')->exists($media->path))->toBeTrue()
        ->and(Storage::disk('local')->allFiles('staged'))->toBe([]);
});

it('batch upload removes failed staged files', function () {
    Storage::fake('local');
    $actor = completeActor();
    $manager = app(MediaManager::class);
    $bad = putStaged($actor, 'broken.png', 'this is not an image');
    $out = $manager->ingestMany($actor, [$bad]);
    expect($out['failed'])->toBe(1)
        ->and(Storage::disk('local')->allFiles('staged'))->toBe([]);
});

it('trashMany skips in-use items individually', function () {
    Storage::fake('local');
    $actor = completeActor();
    $manager = app(MediaManager::class);
    $used = $manager->ingest($actor, putStaged($actor, 'used.png', completePng()), 'used.png', null, false);
    $free = $manager->ingest($actor, putStaged($actor, 'free.png', completePng(21, 20)), 'free.png', null, false);
    Content::create(['uuid' => (string)\Illuminate\Support\Str::uuid(), 'type' => 'page', 'title' => 'T', 'slug' => 'tm-' . uniqid(), 'featured_media_id' => $used->id]);
    $out = $manager->trashMany($actor, [$used->id, $free->id]);
    expect($out)->toBe(['trashed' => 1, 'skipped' => 1])
        ->and($free->fresh()->status)->toBe('trashed')
        ->and($used->fresh()->deleted_at)->toBeNull();
});

it('folder ownership, visibility and non-empty delete rules hold', function () {
    Storage::fake('local');
    $owner = completeActor('editor');
    $other = completeActor('editor');
    $manager = app(MediaManager::class);
    $folder = $manager->createFolder($owner, 'Của tôi');
    expect($folder->owner_id)->toBe($owner->id);
    // Other editor cannot parent into it, move it, or ingest into it.
    expect(fn () => $manager->createFolder($other, 'Chui vào', $folder->id))->toThrow(ValidationException::class)
        ->and(fn () => $manager->moveFolder($other, $folder, null))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
    $staged = putStaged($other, 'x.png', completePng());
    expect(fn () => $manager->ingest($other, $staged, 'x.png', null, false, $folder->id))->toThrow(ValidationException::class);
    // Non-empty folders cannot be deleted.
    $manager->ingest($owner, putStaged($owner, 'in.png', completePng()), 'in.png', null, false, $folder->id);
    expect(fn () => $manager->deleteFolder($owner, $folder))->toThrow(ValidationException::class);
    $empty = $manager->createFolder($owner, 'Trống');
    $manager->deleteFolder($owner, $empty);
    expect($empty->fresh())->toBeNull();
});

it('url import blocks redirects to private targets, unsupported content and oversized bodies, and cleans up', function () {
    Storage::fake('local');
    if (!gethostbynamel('example.com')) {
        $this->markTestSkipped('DNS unavailable');
    }
    $actor = completeActor();
    $manager = app(MediaManager::class);

    Http::fake(['*' => Http::response('', 302, ['Location' => 'http://127.0.0.1/secret.png'])]);
    expect(fn () => $manager->importFromUrl($actor, 'https://example.com/pic.png'))->toThrow(ValidationException::class);

    Http::fake(['*' => Http::response('<html>hi</html>', 200, ['Content-Type' => 'text/html'])]);
    expect(fn () => $manager->importFromUrl($actor, 'https://example.com/pic.png'))->toThrow(ValidationException::class);

    Http::fake(['*' => Http::response(completePng(), 200, ['Content-Type' => 'image/png', 'Content-Length' => (string)(config('security.uploads.max_bytes') + 1)])]);
    expect(fn () => $manager->importFromUrl($actor, 'https://example.com/pic.png'))->toThrow(ValidationException::class);

    Http::fake(['*' => Http::response('not-a-real-png', 200, ['Content-Type' => 'image/png'])]);
    expect(fn () => $manager->importFromUrl($actor, 'https://example.com/pic.png'))->toThrow(ValidationException::class);
    expect(Storage::disk('local')->allFiles('staged'))->toBe([]);
});

it('picker search paginates and public urls fall back to the original while a variant is pending', function () {
    Storage::fake('local');
    $actor = completeActor();
    $manager = app(MediaManager::class);
    foreach (['p1.png', 'p2.png', 'p3.png'] as $i => $name) {
        $manager->ingest($actor, putStaged($actor, $name, completePng(16 + $i, 16)), $name, null, false);
    }
    expect($manager->searchForPicker($actor, null, null, 2))->toHaveCount(2);
    $media = Media::first();
    // No variant generated yet: url() must fall back to the original, not fail.
    expect(app(MediaUrl::class)->url($media->id, 'product-card'))->toContain('/media/' . $media->uuid);
});

it('renders the media library, upload form (with paste support) and editor picker pages', function () {
    $admin = completeActor();
    $this->actingAs($admin)->get('/admin/media')->assertOk()->assertSee('Thư mục mới');
    $this->actingAs($admin)->get('/admin/media/create')->assertOk()->assertSee('cms-media-paste', false);
    $this->actingAs($admin)->get('/admin/posts/create')->assertOk();
});

it('media library grid previews use generated thumbnails, never originals', function () {
    Storage::fake('local');
    $admin = completeActor();
    \App\Models\MediaPreset::create(['key' => 'admin-thumb', 'width' => 150, 'height' => 150, 'mode' => 'cover', 'quality' => 85, 'format' => 'auto', 'auto' => true]);
    $img = imagecreatetruecolor(300, 200);
    ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
    $uuid = (string) \Illuminate\Support\Str::uuid();
    Storage::disk('local')->put("media/{$uuid}/v1/original.png", $bytes);
    $media = Media::create(['uuid' => $uuid, 'name' => 'grid.png', 'disk' => 'local', 'path' => "media/{$uuid}/v1/original.png", 'mime' => 'image/png', 'width' => 300, 'height' => 200, 'size' => strlen($bytes), 'sha256' => hash('sha256', $bytes), 'version' => 1]);

    $res = $this->actingAs($admin)->get('/admin/media');
    $res->assertOk();
    $html = (string)$res->getContent();
    expect($html)->not->toContain('/media/' . $uuid . '/original')
        ->and(\App\Models\MediaVariant::where('media_id', $media->id)->exists())->toBeTrue();
});
