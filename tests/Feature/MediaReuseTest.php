<?php
use App\Cms\Content\ContentService;
use App\Cms\Media\{MediaManager, MediaUrl};
use App\Filament\Support\Fields;
use App\Models\{Media, PublishedContent, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function reusePng(int $w, int $h): string
{
    $img = imagecreatetruecolor($w, $h);
    ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
    return $bytes;
}
function reuseMedia(User $actor, MediaManager $m, string $name): Media
{
    Storage::disk('local')->put("staged/{$actor->id}/{$name}", reusePng(32, 32));
    return $m->ingest($actor, "staged/{$actor->id}/{$name}", $name, null, false);
}

it('reuses the same media ID across product, post and page including OG image', function () {
    Storage::fake('local');
    $actor = cmsActor();
    $m = app(MediaManager::class);
    $hero = reuseMedia($actor, $m, 'hero.png');
    $gallery = reuseMedia($actor, $m, 'gallery.png');
    $svc = app(ContentService::class);
    $url = app(MediaUrl::class);

    foreach (['product', 'post', 'page'] as $type) {
        $data = draft('Trang ' . $type, 'trang-' . $type) + [
            'featured_media_id' => $hero->id,
            'hero_media_id' => $hero->id,
            'hero_mobile_media_id' => $hero->id,
            'gallery' => [$gallery->id],
        ];
        $content = $svc->saveDraft($actor, $type, $data);
        $svc->publish($actor, $content);
    }

    expect(PublishedContent::count())->toBe(3);
    foreach (PublishedContent::all() as $published) {
        expect($published->snapshot['featured_media_id'])->toBe($hero->id)
            ->and($published->snapshot['hero_media_id'])->toBe($hero->id)
            ->and($published->snapshot['hero_mobile_media_id'])->toBe($hero->id)
            ->and($published->snapshot['gallery'])->toBe([$gallery->id]);
    }
    // OG image and hero variants resolve from the same media record.
    expect($url->url($hero->id, 'og-image'))->not->toBeEmpty()
        ->and($url->url($hero->id, 'banner-desktop'))->not->toBeEmpty()
        ->and($m->isInUse($hero))->toBeTrue();
});

it('picker labels include an escaped thumbnail', function () {
    Storage::fake('local');
    $actor = cmsActor();
    $m = app(MediaManager::class);
    $media = reuseMedia($actor, $m, 'thumb.png');
    $media->forceFill(['name' => '<script>alert(1)</script>'])->save();
    $preset = \App\Models\MediaPreset::create(['key' => 'admin-thumb', 'width' => 150, 'height' => 150, 'mode' => 'cover', 'quality' => 85, 'format' => 'auto', 'auto' => true]);
    app(\App\Cms\Media\ThumbnailService::class)->generate($media->fresh(), $preset);
    $label = Fields::pickerLabel($media->fresh());
    expect((string) $label)->toContain('<img')
        ->and((string) $label)->not->toContain('<script>alert(1)</script>')
        ->and((string) $label)->toContain('&lt;script&gt;');
    $field = Fields::media('featured_media_id', 'Ảnh đại diện');
    expect($field)->toBeInstanceOf(\App\Filament\Forms\Components\MediaPickerField::class)
        ->and($field->isMultiple())->toBeFalse();
});
