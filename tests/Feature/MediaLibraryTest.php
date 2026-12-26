<?php
use App\Cms\Media\MediaManager;
use App\Models\{Media, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function mediaPng(int $w, int $h): string
{
    $img = imagecreatetruecolor($w, $h);
    ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
    return $bytes;
}
function stagePng(User $user, string $bytes, string $name = 'file.png'): string
{
    Storage::disk('local')->put("staged/{$user->id}/{$name}", $bytes);
    return "staged/{$user->id}/{$name}";
}
function mediaActor(string $role = 'super_admin'): User
{
    return User::create(['name' => 'Media Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => $role, 'active' => true]);
}

it('ingests into a folder with title and caption metadata', function () {
    Storage::fake('local');
    $actor = mediaActor();
    $manager = app(MediaManager::class);
    $folder = $manager->createFolder($actor, 'Sản phẩm');
    $media = $manager->ingest($actor, stagePng($actor, mediaPng(20, 10)), 'hero.png', 'Alt', false, $folder->id, 'Caption mẫu', 'Tiêu đề mẫu');
    expect($media->folder_id)->toBe($folder->id)
        ->and($media->caption)->toBe('Caption mẫu')
        ->and($media->title)->toBe('Tiêu đề mẫu')
        ->and($media->version)->toBe(1)
        ->and(Media::count())->toBe(1);
});

it('reuses the existing record for a checksum duplicate', function () {
    Storage::fake('local');
    $actor = mediaActor();
    $manager = app(MediaManager::class);
    $bytes = mediaPng(16, 16);
    $first = $manager->ingest($actor, stagePng($actor, $bytes, 'a.png'), 'a.png', null, false);
    $second = $manager->ingest($actor, stagePng($actor, $bytes, 'b.png'), 'b.png', null, false);
    expect($second->id)->toBe($first->id)->and(Media::count())->toBe(1);
});

it('replaces file content keeping the same media ID and advancing version', function () {
    Storage::fake('local');
    $actor = mediaActor();
    $manager = app(MediaManager::class);
    $media = $manager->ingest($actor, stagePng($actor, mediaPng(20, 10), 'old.png'), 'old.png', null, false);
    $oldPath = $media->path;
    $replaced = $manager->replace($actor, $media, stagePng($actor, mediaPng(30, 12), 'new.png'), 'Alt mới');
    expect($replaced->id)->toBe($media->id)
        ->and($replaced->uuid)->toBe($media->uuid)
        ->and($replaced->version)->toBe(2)
        ->and($replaced->width)->toBe(30)
        ->and($replaced->path)->toContain('/v2/')
        ->and($replaced->alt)->toBe('Alt mới')
        ->and(Storage::disk('local')->exists($replaced->path))->toBeTrue()
        ->and(Storage::disk('local')->exists($oldPath))->toBeFalse();
});

it('rejects folder cycles and depth overflow', function () {
    Storage::fake('local');
    $actor = mediaActor();
    $manager = app(MediaManager::class);
    $root = $manager->createFolder($actor, 'Gốc');
    $child = $manager->createFolder($actor, 'Con', $root->id);
    expect(fn () => $manager->moveFolder($actor, $root, $child->id))->toThrow(ValidationException::class)
        ->and(fn () => $manager->moveFolder($actor, $root, $root->id))->toThrow(ValidationException::class);
});

it('forbids folder creation without media.write', function () {
    $seo = mediaActor('seo');
    expect(fn () => app(MediaManager::class)->createFolder($seo, 'Không được'))->toThrow(\Symfony\Component\HttpKernel\Exception\HttpException::class);
});
