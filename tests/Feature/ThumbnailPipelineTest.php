<?php
use App\Cms\Media\{MediaManager, MediaUrl, ThumbnailService};
use App\Jobs\GenerateThumbnail;
use App\Models\{Media, MediaPreset, MediaVariant, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\{Queue, Storage};

uses(RefreshDatabase::class);

function thumbService(): ThumbnailService { return app(ThumbnailService::class); }
function thumbMedia(string $uuid, int $w, int $h, array $extra = []): Media
{
    $img = imagecreatetruecolor($w, $h);
    // Left half black, right half white (for focal-point tests).
    imagefilledrectangle($img, 0, 0, intdiv($w, 2) - 1, $h, imagecolorallocate($img, 0, 0, 0));
    imagefilledrectangle($img, intdiv($w, 2), 0, $w - 1, $h, imagecolorallocate($img, 255, 255, 255));
    ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
    Storage::disk('local')->put("media/{$uuid}/v1/original.png", $bytes);
    return Media::create(array_merge(['uuid' => $uuid, 'name' => $uuid . '.png', 'alt' => null, 'disk' => 'local', 'path' => "media/{$uuid}/v1/original.png", 'mime' => 'image/png', 'width' => $w, 'height' => $h, 'size' => strlen($bytes), 'sha256' => hash('sha256', $bytes), 'version' => 1], $extra));
}
function thumbPreset(array $over = []): MediaPreset
{
    return MediaPreset::create(array_merge(['key' => 'p-' . uniqid(), 'width' => 10, 'height' => 10, 'mode' => 'cover', 'quality' => 85, 'format' => 'auto', 'auto' => true], $over));
}
function thumbVariantPixel(MediaVariant $v): array
{
    $bytes = Storage::disk('local')->get($v->path);
    $img = imagecreatefromstring($bytes);
    $rgb = imagecolorat($img, 0, 0);
    $out = [($rgb >> 16) & 0xFF, ($rgb >> 8) & 0xFF, $rgb & 0xFF];
    imagedestroy($img);
    return $out;
}

it('contain does not upscale and stretch forces exact dimensions', function () {
    Storage::fake('local');
    $media = thumbMedia('t-contain', 40, 20);
    $contain = thumbService()->generate($media, thumbPreset(['mode' => 'contain', 'width' => 100, 'height' => 100]));
    expect([$contain->width, $contain->height])->toBe([40, 20]);
    $stretch = thumbService()->generate($media, thumbPreset(['mode' => 'stretch', 'width' => 33, 'height' => 17]));
    expect([$stretch->width, $stretch->height])->toBe([33, 17]);
});

it('cover crop follows the focal point', function () {
    Storage::fake('local');
    $left = thumbMedia('t-focal-l', 100, 50, ['focal_x' => 0, 'focal_y' => 500]);
    $right = thumbMedia('t-focal-r', 100, 50, ['focal_x' => 1000, 'focal_y' => 500]);
    $preset = thumbPreset(['mode' => 'cover', 'width' => 10, 'height' => 10]);
    $leftPixel = thumbVariantPixel(thumbService()->generate($left, $preset));
    $rightPixel = thumbVariantPixel(thumbService()->generate($right, $preset));
    expect($leftPixel)->toBe([0, 0, 0])->and($rightPixel)->toBe([255, 255, 255]);
});

it('explicit jpeg format encodes jpeg and unsupported codecs are explicit', function () {
    Storage::fake('local');
    $media = thumbMedia('t-jpeg', 40, 40);
    $jpeg = thumbService()->generate($media, thumbPreset(['format' => 'jpeg']));
    $info = getimagesizefromstring((string) Storage::disk('local')->get($jpeg->path));
    expect($info['mime'])->toBe('image/jpeg')->and($jpeg->path)->toEndWith('.jpg')->and($jpeg->checksum)->toBe(hash('sha256', (string) Storage::disk('local')->get($jpeg->path)));
    if (!function_exists('imageavif')) {
        expect(fn () => thumbService()->generate($media, thumbPreset(['format' => 'avif'])))->toThrow(\RuntimeException::class);
    }
});

it('preset changes bump version and generate a new variant', function () {
    Storage::fake('local');
    $media = thumbMedia('t-version', 40, 40);
    $preset = thumbPreset(['width' => 20, 'height' => 20]);
    $first = thumbService()->generate($media, $preset);
    $preset->forceFill(['quality' => 50])->save();
    expect($preset->fresh()->version)->toBe(2);
    $second = thumbService()->generate($media, $preset->fresh());
    expect($second->id)->not->toBe($first->id)
        ->and(MediaVariant::where('media_id', $media->id)->count())->toBe(2);
});

it('duplicate generation yields one variant', function () {
    Storage::fake('local');
    $media = thumbMedia('t-dupe', 40, 40);
    $preset = thumbPreset();
    $a = thumbService()->generate($media, $preset);
    $b = thumbService()->generate($media, $preset);
    expect($b->id)->toBe($a->id)->and(MediaVariant::count())->toBe(1);
});

it('stale queued jobs are dropped by version recheck', function () {
    Storage::fake('local');
    $media = thumbMedia('t-stale', 40, 40);
    $preset = thumbPreset();
    (new GenerateThumbnail($media->id, $preset->id, 'stale-sha', (int)$preset->fresh()->version))->handle(thumbService());
    expect(MediaVariant::count())->toBe(0);
    (new GenerateThumbnail($media->id, $preset->id, $media->sha256, (int)$preset->fresh()->version))->handle(thumbService());
    expect(MediaVariant::count())->toBe(1);
});

it('protects private variants and ignores unknown preset keys', function () {
    Storage::fake('local');
    $owner = User::create(['name' => 'TO', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'editor', 'active' => true]);
    $uuid = (string) \Illuminate\Support\Str::uuid();
    $media = thumbMedia($uuid, 40, 40, ['is_private' => true, 'owner_id' => $owner->id, 'path' => "private-media/{$uuid}/v1/original.png"]);
    Storage::disk('local')->put("private-media/{$uuid}/v1/original.png", Storage::disk('local')->get("media/{$uuid}/v1/original.png"));
    $variant = thumbService()->generate($media, thumbPreset(['key' => 'secret-preset']));
    $routeUrl = route('cms.media', ['uuid' => $media->uuid, 'variant' => $variant->id]);
    $this->get($routeUrl)->assertNotFound();
    $this->actingAs($owner)->get($routeUrl)->assertOk();
    $url = app(MediaUrl::class);
    expect($url->url($media->id, 'no-such-preset'))->toBeNull();
});

it('bulk regeneration queues one job per live media and srcset uses generated variants only', function () {
    Storage::fake('local');
    $a = thumbMedia('t-bulk-a', 40, 40);
    $b = thumbMedia('t-bulk-b', 40, 40);
    $thumbMediaTrashed = thumbMedia('t-bulk-c', 40, 40, ['deleted_at' => now(), 'status' => 'trashed']);
    $preset = thumbPreset(['key' => 'bulk-preset', 'width' => 24, 'height' => 24]);
    Queue::fake();
    expect(thumbService()->regenerateAll($preset))->toBe(2);
    Queue::assertPushed(GenerateThumbnail::class, 2);

    thumbService()->generate($a, $preset);
    $srcset = app(MediaUrl::class)->srcset($a->id, ['bulk-preset', 'missing-preset']);
    expect($srcset)->toContain('24w')->and($srcset)->not->toContain('missing');
});
