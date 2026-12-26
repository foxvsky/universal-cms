<?php
use App\Cms\Media\MediaManager;
use App\Models\{Content, Media, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Http, Storage};
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function lifecyclePng(int $w, int $h): string
{
    $img = imagecreatetruecolor($w, $h);
    imagefilledrectangle($img, 0, 0, $w, $h, imagecolorallocate($img, 200, 40, 40));
    ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
    return $bytes;
}
function stageBytes(User $user, string $bytes, string $name): string
{
    Storage::disk('local')->put("staged/{$user->id}/{$name}", $bytes);
    return "staged/{$user->id}/{$name}";
}
function lifecycleActor(string $role = 'super_admin'): User
{
    return User::create(['name' => 'Lifecycle Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => $role, 'active' => true]);
}
function ingestPng(MediaManager $m, User $u, int $w = 40, int $h = 20, bool $private = false, string $name = 'img.png'): Media
{
    return $m->ingest($u, stageBytes($u, lifecyclePng($w, $h), $name), $name, null, $private);
}

it('transform rotates, crops and sets focal point as a new version', function () {
    Storage::fake('local');
    $actor = lifecycleActor();
    $m = app(MediaManager::class);
    $media = ingestPng($m, $actor, 40, 20);
    $rotated = $m->transform($actor, $media, ['rotate' => 90]);
    expect($rotated->id)->toBe($media->id)
        ->and($rotated->version)->toBe(2)
        ->and($rotated->width)->toBe(20)
        ->and($rotated->height)->toBe(40);
    $cropped = $m->transform($actor, $rotated, ['crop' => ['x' => 0, 'y' => 0, 'w' => 10, 'h' => 10]]);
    expect($cropped->version)->toBe(3)->and($cropped->width)->toBe(10);
    $focal = $m->transform($actor, $cropped, ['focal_x' => 250, 'focal_y' => 750]);
    expect($focal->version)->toBe(3)->and($focal->focal_x)->toBe(250)->and($focal->focal_y)->toBe(750);
    expect(fn () => $m->transform($actor, $focal, ['crop' => ['x' => 0, 'y' => 0, 'w' => 999, 'h' => 10]]))->toThrow(ValidationException::class);
});

it('blocks SSRF targets on URL import', function () {
    Storage::fake('local');
    $actor = lifecycleActor();
    $m = app(MediaManager::class);
    foreach ([
        'http://127.0.0.1/admin',
        'http://localhost/x.png',
        'http://169.254.169.254/latest/meta-data/',
        'https://10.0.0.5/x.png',
        'https://192.168.1.1/x.png',
        'ftp://example.com/x.png',
        'https://user:pass@example.com/x.png',
        'https://example.com:8443/x.png',
        'http://[::1]/x.png',
    ] as $url) {
        try {
            $m->importFromUrl($actor, $url);
            $this->fail('URL should be blocked: ' . $url);
        } catch (ValidationException $e) {
            expect($e->errors())->toHaveKey('url');
        }
    }
});

it('imports an image from a safe remote URL', function () {
    if (!gethostbynamel('example.com')) {
        $this->markTestSkipped('DNS unavailable for example.com');
    }
    Storage::fake('local');
    $actor = lifecycleActor();
    Http::fake(['*' => Http::response(lifecyclePng(24, 24), 200, ['Content-Type' => 'image/png'])]);
    $media = app(MediaManager::class)->importFromUrl($actor, 'https://example.com/pic.png');
    expect($media->mime)->toBe('image/png')->and($media->width)->toBe(24);
});

it('blocks trash when media is referenced by content or a registered usage', function () {
    Storage::fake('local');
    $actor = lifecycleActor();
    $m = app(MediaManager::class);
    $media = ingestPng($m, $actor);
    $content = Content::create(['uuid' => (string) \Illuminate\Support\Str::uuid(), 'type' => 'page', 'title' => 'T', 'slug' => 't-' . uniqid(), 'featured_media_id' => $media->id]);
    expect(fn () => $m->trash($actor, $media))->toThrow(ValidationException::class);
    $content->forceFill(['featured_media_id' => null])->save();

    $m->registerUsage($media, 'content', $content->id, 'featured');
    expect($m->isInUse($media))->toBeTrue()
        ->and(fn () => $m->trash($actor, $media))->toThrow(ValidationException::class);
    $m->unregisterUsage($media, 'content', $content->id, 'featured');
    expect($m->isInUse($media))->toBeFalse();
});

it('trashes, restores and purges after the grace period', function () {
    Storage::fake('local');
    $actor = lifecycleActor();
    $m = app(MediaManager::class);
    $media = ingestPng($m, $actor);
    $path = $media->path;
    $trashed = $m->trash($actor, $media);
    expect($trashed->status)->toBe('trashed')->and($trashed->deleted_at)->not->toBeNull();
    expect(fn () => $m->purge($actor, $media))->toThrow(ValidationException::class);
    $restored = $m->restore($actor, $media);
    expect($restored->status)->toBe('active')->and($restored->deleted_at)->toBeNull();
    $m->trash($actor, $media);
    $media->forceFill(['deleted_at' => now()->subDays(8)])->save();
    $m->purge($actor, $media);
    expect(Media::find($media->id))->toBeNull()
        ->and(Storage::disk('local')->exists($path))->toBeFalse();
});

it('enforces per-user storage quota', function () {
    Storage::fake('local');
    $actor = lifecycleActor('editor');
    config(['security.uploads.max_bytes_per_user' => 10]); // smaller than any real PNG
    $m = app(MediaManager::class);
    expect(fn () => ingestPng($m, $actor, 40, 20))->toThrow(ValidationException::class);
    config(['security.uploads.max_bytes_per_user' => 0]);
    expect(ingestPng($m, $actor, 40, 20, false, 'ok.png')->id)->toBeGreaterThan(0);
});

it('serves private media only to its owner or super admin', function () {
    Storage::fake('local');
    $owner = lifecycleActor('editor');
    $other = lifecycleActor('editor');
    $m = app(MediaManager::class);
    $private = ingestPng($m, $owner, 16, 16, true, 'secret.png');
    $public = ingestPng($m, $owner, 16, 16, false, 'open.png');
    $url = fn ($media) => route('cms.media', ['uuid' => $media->uuid, 'variant' => 'original']);

    $this->get($url($public))->assertOk();
    $this->get($url($private))->assertNotFound();
    $this->actingAs($other)->get($url($private))->assertNotFound();
    $this->actingAs($owner)->get($url($private))->assertOk();
});

it('reports missing capability for video and pdf', function () {
    Storage::fake('local');
    $actor = lifecycleActor();
    $m = app(MediaManager::class);
    expect($m->supportsMime('video/mp4'))->toBeFalse()
        ->and($m->supportsMime('application/pdf'))->toBeFalse()
        ->and($m->supportsMime('image/png'))->toBeTrue();
    expect(fn () => $m->ingest($actor, stageBytes($actor, 'fake mp4 bytes', 'clip.mp4'), 'clip.mp4', null))->toThrow(ValidationException::class);
});
