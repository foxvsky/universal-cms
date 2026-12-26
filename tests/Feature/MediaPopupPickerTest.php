<?php
use App\Cms\Media\MediaManager;
use App\Filament\Support\Fields;
use App\Models\{Media, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function popupPng(int $w = 20, int $h = 20): string
{
    $img = imagecreatetruecolor($w, $h);
    ob_start(); imagepng($img); $b = ob_get_clean(); imagedestroy($img);
    return $b;
}
function popupActor(string $role = 'super_admin'): User
{
    return User::create(['name' => 'Popup Actor', 'email' => uniqid() . '@example.test', 'password' => 'FixtureOnly_123!', 'role' => $role, 'active' => true]);
}
function popupIngest(User $u, MediaManager $m, string $name, ?int $folderId = null, bool $private = false, string $caption = ''): Media
{
    static $seq = 0; Storage::disk('local')->put("staged/{$u->id}/{$name}", popupPng(18 + (++$seq), 18));
    return $m->ingest($u, "staged/{$u->id}/{$name}", $name, null, $private, $folderId, $caption !== '' ? $caption : null);
}

it('popup search endpoint returns authorized paginated thumbnails with folders', function () {
    Storage::fake('local');
    $actor = popupActor('editor');
    $other = popupActor('editor');
    $m = app(MediaManager::class);
    \App\Models\MediaPreset::create(['key' => 'admin-thumb', 'width' => 150, 'height' => 150, 'mode' => 'cover', 'quality' => 85, 'format' => 'auto', 'auto' => true]);
    $folder = $m->createFolder($actor, 'Album A');
    popupIngest($actor, $m, 'mot.png', $folder->id, false, 'Biển xanh');
    popupIngest($actor, $m, 'hai.png', null, false);
    popupIngest($other, $m, 'rieng.png', null, true);

    $res = $this->actingAs($actor)->getJson('/media-picker/search?per_page=1');
    $res->assertOk()
        ->assertJsonPath('meta.total', 2)
        ->assertJsonPath('meta.last_page', 2)
        ->assertJsonPath('data.0.thumb', fn ($v) => is_string($v) && $v !== '' && !str_contains($v, '/original'));
    $ids = collect($res->json('data'))->pluck('id');
    expect($ids)->not->toContain(Media::where('name', 'rieng.png')->value('id'));

    $byFolder = $this->actingAs($actor)->getJson('/media-picker/search?folder_id=' . $folder->id);
    $byFolder->assertOk()->assertJsonPath('meta.total', 1)
        ->assertJsonPath('data.0.name', 'mot.png')
        ->assertJsonPath('folders.0.name', 'Album A');

    $byQuery = $this->actingAs($actor)->getJson('/media-picker/search?q=' . urlencode('Biển'));
    $byQuery->assertOk()->assertJsonPath('data.0.name', 'mot.png');
    $this->assertTrue(collect($byQuery->json('folders'))->contains('name', 'Album A'));
});

it('popup search requires authentication', function () {
    $this->getJson('/media-picker/search')->assertUnauthorized();
});

it('popup upload endpoint ingests files keeping original names', function () {
    Storage::fake('local');
    $actor = popupActor('editor');
    $file = UploadedFile::fake()->image('ảnh-chọn.png', 24, 24);
    $res = $this->actingAs($actor)->post('/media-picker/upload', ['files' => [$file]], ['Accept' => 'application/json']);
    $res->assertOk()->assertJsonPath('created.0.name', 'ảnh-chọn.png')->assertJsonPath('failed', 0);
    expect(Media::where('name', 'ảnh-chọn.png')->exists())->toBeTrue();
});

it('popup upload is forbidden without media.write', function () {
    $seo = popupActor('seo');
    $this->actingAs($seo)->post('/media-picker/upload', ['files' => [UploadedFile::fake()->image('x.png')]], ['Accept' => 'application/json'])->assertForbidden();
});

it('editor form renders the popup picker field', function () {
    $admin = popupActor();
    $field = Fields::media('gallery', 'Album', true);
    expect($field)->toBeInstanceOf(\App\Filament\Forms\Components\MediaPickerField::class)
        ->and($field->isMultiple())->toBeTrue();
    $this->actingAs($admin)->get('/admin/posts/create')->assertOk()->assertSee('data-media-picker', false);
});

it('picker search only serves thumbnails: generates on demand or returns a null placeholder', function () {
    Storage::fake('local');
    $actor = popupActor('editor');
    $m = app(MediaManager::class);
    $media = popupIngest($actor, $m, 'no-preset.png');

    // No admin-thumb preset exists yet: thumb must be null (placeholder), never the original.
    $res = $this->actingAs($actor)->getJson('/media-picker/search?q=no-preset');
    $res->assertOk()->assertJsonPath('data.0.thumb', null);
    expect(\App\Models\MediaVariant::where('media_id', $media->id)->count())->toBe(0);

    // With the preset registered the endpoint generates the thumbnail on demand.
    \App\Models\MediaPreset::create(['key' => 'admin-thumb', 'width' => 150, 'height' => 150, 'mode' => 'cover', 'quality' => 85, 'format' => 'auto', 'auto' => true]);
    $res2 = $this->actingAs($actor)->getJson('/media-picker/search?q=no-preset');
    $res2->assertOk();
    $thumb = $res2->json('data.0.thumb');
    $variant = \App\Models\MediaVariant::where('media_id', $media->id)->first();
    expect($thumb)->toBeString()->and($thumb)->not->toContain('/original')
        ->and($variant)->not->toBeNull()
        ->and($variant->width)->toBeLessThanOrEqual(150)
        ->and(Storage::disk('local')->exists($variant->path))->toBeTrue();

    // Second search reuses the same generated variant (no duplicate generation).
    $res3 = $this->actingAs($actor)->getJson('/media-picker/search?q=no-preset');
    expect($res3->json('data.0.thumb'))->toBe($thumb)
        ->and(\App\Models\MediaVariant::where('media_id', $media->id)->count())->toBe(1);
});
