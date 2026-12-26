<?php
use App\Cms\Media\MediaManager;
use App\Filament\Support\Fields;
use App\Models\{Media, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

uses(RefreshDatabase::class);

function pickerPng(int $w, int $h): string
{
    $img = imagecreatetruecolor($w, $h);
    ob_start(); imagepng($img); $bytes = ob_get_clean(); imagedestroy($img);
    return $bytes;
}
function stageRaw(User $user, string $bytes, string $name): string
{
    Storage::disk('local')->put("staged/{$user->id}/{$name}", $bytes);
    return "staged/{$user->id}/{$name}";
}
function pickerActor(string $role = 'super_admin'): User
{
    return User::create(['name' => 'Picker Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => $role, 'active' => true]);
}

it('batch ingests valid files and reports invalid ones per-file', function () {
    Storage::fake('local');
    $actor = pickerActor();
    $manager = app(MediaManager::class);
    $folder = $manager->createFolder($actor, 'Batch');
    $out = $manager->ingestMany($actor, [
        stageRaw($actor, pickerPng(10, 10), 'one.png'),
        stageRaw($actor, 'not an image at all', 'fake.png'),
        stageRaw($actor, pickerPng(12, 8), 'two.png'),
    ], $folder->id);
    expect($out['created'])->toHaveCount(2)
        ->and($out['failed'])->toBe(1)
        ->and(Media::count())->toBe(2)
        ->and(Media::where('folder_id', $folder->id)->count())->toBe(2)
        ->and($out['results'][1]['ok'])->toBeFalse();
});

it('rejects batches larger than the cap', function () {
    Storage::fake('local');
    $actor = pickerActor();
    $paths = [];
    foreach (range(1, 21) as $i) {
        $paths[] = stageRaw($actor, pickerPng(4, 4), "f{$i}.png");
    }
    expect(fn () => app(MediaManager::class)->ingestMany($actor, $paths))->toThrow(ValidationException::class);
});

it('picker search matches caption and scopes by folder', function () {
    Storage::fake('local');
    $actor = pickerActor();
    $manager = app(MediaManager::class);
    $folderA = $manager->createFolder($actor, 'A');
    $folderB = $manager->createFolder($actor, 'B');
    $manager->ingest($actor, stageRaw($actor, pickerPng(10, 10), 'a1.png'), 'a1.png', null, false, $folderA->id, 'Biển đảo quê hương');
    $manager->ingest($actor, stageRaw($actor, pickerPng(11, 9), 'b1.png'), 'b1.png', null, false, $folderB->id, 'Núi non');

    $byCaption = $manager->searchForPicker($actor, 'Biển');
    $byFolder = $manager->searchForPicker($actor, null, $folderB->id);
    expect($byCaption)->toHaveCount(1)
        ->and($byCaption->first()->folder_id)->toBe($folderA->id)
        ->and($byFolder)->toHaveCount(1)
        ->and($byFolder->first()->name)->toBe('b1.png');
});

it('picker excludes other users private media but includes own', function () {
    Storage::fake('local');
    $owner = pickerActor('editor');
    $other = pickerActor('editor');
    $manager = app(MediaManager::class);
    $manager->ingest($owner, stageRaw($owner, pickerPng(10, 10), 'secret.png'), 'secret.png', null, true);
    $manager->ingest($owner, stageRaw($owner, pickerPng(9, 9), 'open.png'), 'open.png', null, false);

    expect($manager->searchForPicker($other)->pluck('name')->all())->toBe(['open.png'])
        ->and($manager->searchForPicker($owner)->pluck('name')->all())->toContain('secret.png');
});

it('media field supports multiple selection for authorized users', function () {
    $actor = pickerActor();
    $this->actingAs($actor);
    $field = Fields::media('gallery', 'Album ảnh', true);
    expect($field->isMultiple())->toBeTrue();
    $single = Fields::media('featured_media_id', 'Ảnh đại diện');
    expect($single->isMultiple())->toBeFalse();
});
