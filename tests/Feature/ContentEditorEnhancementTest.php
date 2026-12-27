<?php

use App\Cms\Content\{ContentService, TableOfContents};
use App\Cms\Media\MediaManager;
use App\Models\{Media, User};
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;

uses(RefreshDatabase::class);

function editorFixturePng(): string
{
    $image = imagecreatetruecolor(48, 32);
    ob_start();
    imagepng($image);
    $bytes = ob_get_clean();
    imagedestroy($image);
    return $bytes;
}

function editorFixtureActor(): User
{
    return User::create(['name' => 'Editor Fixture', 'email' => uniqid('editor-', true).'@example.test', 'password' => 'FixtureOnly_123!', 'role' => 'super_admin', 'active' => true]);
}

function editorFixtureMedia(User $actor, string $name): Media
{
    Storage::disk('local')->put("staged/{$actor->id}/{$name}", editorFixturePng());
    return app(MediaManager::class)->ingest($actor, "staged/{$actor->id}/{$name}", $name, null, false);
}

it('preserves media IDs in revisions, renders safe URLs, tracks usage, and shares nested H2-H4 anchors', function () {
    Storage::fake('local');
    $actor = editorFixtureActor();
    $first = editorFixtureMedia($actor, 'editor-first.png');
    $replacement = editorFixtureMedia($actor, 'editor-replacement.png');
    $service = app(ContentService::class);

    $content = $service->saveDraft($actor, 'page', [
        'title' => 'Editor QA', 'slug' => 'editor-qa', 'layout' => 'boxed', 'toc_enabled' => true,
        'body' => '<script>window.pwned=true</script><h2>Điện mặt trời</h2><img data-id="'.$first->id.'" src="https://invalid.example/leak.png" alt="Tấm pin" width="32"><p>Chú thích ảnh</p><h3>Điện mặt trời</h3><h4>Chi tiết kỹ thuật</h4>',
    ]);

    $revision = $content->revisions()->latest('id')->firstOrFail();
    expect($revision->snapshot['body'])->toContain('data-id="'.$first->id.'"')
        ->and($revision->snapshot['body'])->not->toContain('https://invalid.example/leak.png')
        ->and($revision->snapshot['body'])->not->toContain('<script>')
        ->and($revision->snapshot['toc_enabled'])->toBeTrue()
        ->and($first->fresh()->id)->toBe($first->id)
        ->and(\App\Models\MediaUsage::where('media_id', $first->id)->where('owner_alias', 'content-body')->exists())->toBeTrue();

    $service->publish($actor, $content);
    $path = app(\App\Cms\Routing\UrlRegistry::class)->pathFor($content->id);
    $html = (string) $this->get($path)->assertOk()->getContent();
    expect($html)->toContain(app(\App\Cms\Media\MediaUrl::class)->url($first->id))
        ->and($html)->toContain('alt="Tấm pin"')
        ->and($html)->not->toContain('window.pwned')
        ->and($html)->not->toContain('https://invalid.example/leak.png')
        ->and($html)->toContain('href="#dien-mat-troi"')
        ->and($html)->toContain('href="#dien-mat-troi-2"')
        ->and($html)->toContain('href="#chi-tiet-ky-thuat"');

    $content = $service->saveDraft($actor, 'page', [
        'title' => 'Editor QA', 'slug' => 'editor-qa', 'layout' => 'boxed', 'toc_enabled' => false,
        'body' => '<h2>Điện mặt trời</h2><img data-id="'.$replacement->id.'" alt="Thay thế" src="https://invalid.example/second.png"><h3>Chi tiết</h3>',
    ], $content->fresh(), $content->fresh()->lock_version);
    $service->publish($actor, $content);
    $html = (string) $this->get($path)->assertOk()->getContent();
    preg_match('/<div class="content-body">(.*?)<\/div>/s', $html, $bodyMatch);
    preg_match_all('/<img[^>]*data-id="(\d+)"/i', $bodyMatch[1] ?? '', $renderedMediaIds);
    expect($html)->not->toContain('class="toc"')
        ->and($html)->toContain(app(\App\Cms\Media\MediaUrl::class)->url($replacement->id))
        ->and(array_map('intval', $renderedMediaIds[1] ?? []))->toBe([$replacement->id])
        ->and($html)->not->toContain('https://invalid.example/second.png');

    $restored = $service->restore($actor, $content->fresh(), $revision->id);
    $restoredBody = $restored->revisions()->latest('id')->value('snapshot')['body'];
    expect($restoredBody)->toContain('data-id="'.$first->id.'"')
        ->and($restoredBody)->not->toContain('<script>');
});

it('rejects private inline media and reports deterministic nested Vietnamese heading IDs', function () {
    Storage::fake('local');
    $actor = editorFixtureActor();
    $private = editorFixtureMedia($actor, 'editor-private.png');
    $private->forceFill(['is_private' => true])->save();

    expect(fn () => app(ContentService::class)->saveDraft($actor, 'post', [
        'title' => 'Private media', 'slug' => 'private-media', 'layout' => 'boxed',
        'body' => '<p><img data-id="'.$private->id.'" src="/ignored" alt="Private"></p>',
    ]))->toThrow(\Illuminate\Validation\ValidationException::class);

    $built = app(TableOfContents::class)->build('<h2>Giới thiệu</h2><h3>Giới thiệu</h3><h4>Giới thiệu</h4><h2>Giới thiệu</h2>');
    $tree = app(TableOfContents::class)->nest($built['items']);
    expect(array_column($built['items'], 'id'))->toBe(['gioi-thieu', 'gioi-thieu-2', 'gioi-thieu-3', 'gioi-thieu-4'])
        ->and($tree)->toHaveCount(2)
        ->and($tree[0]['children'][0]['children'][0]['id'])->toBe('gioi-thieu-3');
});

it('exposes shared insert media and H4 controls on the common content editor', function () {
    $plugin = new \App\Filament\Forms\ContentMediaPlugin();
    expect(array_map(fn ($tool) => $tool->getName(), $plugin->getEditorTools()))->toBe(['insertCmsMedia', 'editCmsImage'])
        ->and(array_map(fn ($action) => $action->getName(), $plugin->getEditorActions()))->toBe(['insertCmsMedia', 'editCmsImage']);
});

it('renders the shared editor controls and keeps private media out of its picker results', function () {
    Storage::fake('local');
    $actor = editorFixtureActor();
    $private = editorFixtureMedia($actor, 'editor-picker-private.png');
    $private->forceFill(['is_private' => true])->save();

    $response = $this->actingAs($actor)->get('/admin/posts/create')->assertOk();
    $response->assertSee('Chèn ảnh từ thư viện')->assertSee('Mục lục tự động')->assertSee('Xem trước mục lục')->assertSee('Sửa văn bản thay thế ảnh')->assertDontSee('attachFiles');

    $picker = \App\Filament\Forms\Components\MediaPickerField::make('media_ids')->multiple()->publicOnly();
    expect($picker->isMultiple())->toBeTrue()
        ->and($picker->isPublicOnly())->toBeTrue();

    $this->actingAs($actor)->getJson('/media-picker/search?public_only=1')
        ->assertOk()->assertJsonPath('meta.total', 0);
});

it('assigns TOC links by heading occurrence rather than duplicate Vietnamese text', function () {
    $built = app(TableOfContents::class)->build('<h2>Giới thiệu</h2><h3>Giới thiệu</h3><h4>Giới thiệu</h4><h2>Giới thiệu</h2>');
    $tree = app(TableOfContents::class)->nest($built['items']);
    $html = view('filament.content.toc-preview-list', ['items' => $tree])->render();

    expect(array_column($built['items'], 'index'))->toBe([0, 1, 2, 3])
        ->and(substr_count($html, 'data-editor-toc-link'))->toBe(4)
        ->and($html)->toContain('data-toc-index="1"')
        ->and($html)->toContain('data-toc-index="3"')
        ->and(file_get_contents(resource_path('js/admin-editor.js')))->toContain('headings[Number(link.dataset.tocIndex)]')
        ->and(file_get_contents(resource_path('js/admin-editor.js')))->toContain(".filter((node) => (node.textContent || '').replace(/\\s+/g, ' ').trim() !== '')")
        ->and(file_get_contents(resource_path('js/admin-editor.js')))->not->toContain('normalizeHeading');

    $reordered = app(TableOfContents::class)->build('<h4>Giới thiệu</h4><h2>Giới thiệu</h2><h3>Mục mới</h3>');
    expect(array_column($reordered['items'], 'index'))->toBe([0, 1, 2])
        ->and(array_column($reordered['items'], 'id'))->toBe(['gioi-thieu', 'gioi-thieu-2', 'muc-moi']);
});
