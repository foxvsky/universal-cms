<?php

namespace App\Filament\Forms;

use App\Cms\Media\MediaUrl;
use App\Filament\Forms\Components\MediaPickerField;
use App\Models\Media;
use Filament\Actions\Action;
use Filament\Forms\Components\RichEditor;
use Filament\Forms\Components\RichEditor\EditorCommand;
use Filament\Forms\Components\RichEditor\Plugins\Contracts\RichContentPlugin;
use Filament\Forms\Components\RichEditor\RichEditorTool;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Illuminate\Validation\ValidationException;

/** Shared media-picker integration for every content body RichEditor. */
final class ContentMediaPlugin implements RichContentPlugin
{
    public function getTipTapPhpExtensions(): array { return []; }
    public function getTipTapJsExtensions(): array { return []; }

    public function getEditorTools(): array
    {
        return [
            RichEditorTool::make('insertCmsMedia')
                ->label('Chèn ảnh từ thư viện')
                ->action()
                ->icon('heroicon-o-photo'),
            RichEditorTool::make('editCmsImage')
                ->label('Sửa văn bản thay thế ảnh')
                ->action(arguments: '{ mediaId: $getEditor().getAttributes("image")?.id, alt: $getEditor().getAttributes("image")?.alt }')
                ->activeKey('image')
                ->disabledWhenNotActive()
                ->icon('heroicon-o-pencil-square'),
        ];
    }

    public function getEditorActions(): array
    {
        return [
            Action::make('insertCmsMedia')
                ->label('Chèn ảnh từ thư viện')
                ->modalHeading('Chèn ảnh vào nội dung')
                ->modalDescription('Chọn một hoặc nhiều ảnh. Ảnh riêng tư không thể chèn vào nội dung công khai.')
                ->schema([
                    MediaPickerField::make('media_ids')->label('Ảnh')->multiple()->publicOnly()->required(),
                    Select::make('alignment')->label('Căn lề')->options(['start' => 'Trái', 'center' => 'Giữa', 'end' => 'Phải'])->default('center')->required(),
                    Select::make('size')->label('Kích thước')->options(['small' => 'Nhỏ', 'medium' => 'Vừa', 'large' => 'Lớn'])->default('large')->required(),
                ])
                ->action(static function (array $arguments, array $data, RichEditor $component): void {
                    $ids = array_values(array_unique(array_map('intval', $data['media_ids'] ?? [])));
                    if (! $ids) return;

                    $mediaById = Media::query()->whereIn('id', $ids)->where('is_private', false)->get()->keyBy('id');
                    if ($mediaById->count() !== count($ids)) {
                        throw ValidationException::withMessages(['media_ids' => 'Một số ảnh không tồn tại hoặc là media riêng tư.']);
                    }
                    $media = collect($ids)->map(fn (int $id) => $mediaById->get($id));

                    $align = in_array($data['alignment'] ?? '', ['start', 'center', 'end'], true) ? $data['alignment'] : 'center';
                    $size = ['small' => 320, 'medium' => 640, 'large' => 960][$data['size'] ?? 'large'] ?? 960;
                    $nodes = [];

                    foreach ($media as $item) {
                        $src = app(MediaUrl::class)->url((int) $item->id);
                        if (! $src) continue;

                        $width = $item->width ? min($size, (int) $item->width) : $size;
                        $height = ($item->width && $item->height) ? (int) round($item->height * $width / $item->width) : null;
                        $alt = trim((string) ($item->alt ?: $item->title ?: $item->name));
                        $image = ['type' => 'image', 'attrs' => [
                            'id' => (int) $item->id,
                            'src' => $src,
                            'alt' => $alt,
                            'title' => null,
                            'width' => $width,
                            'height' => $height,
                        ]];
                        $nodes[] = ['type' => 'paragraph', 'attrs' => ['textAlign' => $align], 'content' => [$image]];

                        $caption = trim((string) $item->caption);
                        if ($caption !== '') {
                            $nodes[] = ['type' => 'paragraph', 'attrs' => ['textAlign' => $align], 'content' => [['type' => 'text', 'text' => $caption]]];
                        }
                    }

                    if ($nodes) {
                        $component->runCommands([
                            EditorCommand::make('insertContent', arguments: [$nodes]),
                        ], editorSelection: $arguments['editorSelection'] ?? null);
                    }
                }),
            Action::make('editCmsImage')
                ->label('Sửa văn bản thay thế ảnh')
                ->modalHeading('Văn bản thay thế ảnh')
                ->schema([TextInput::make('alt')->label('Văn bản thay thế')->maxLength(1000)])
                ->fillForm(static fn (array $arguments): array => ['alt' => $arguments['alt'] ?? null])
                ->action(static function (array $arguments, array $data, RichEditor $component): void {
                    $mediaId = filter_var($arguments['mediaId'] ?? null, FILTER_VALIDATE_INT);
                    $media = $mediaId ? Media::query()->whereKey($mediaId)->where('is_private', false)->first() : null;
                    $selection = $arguments['editorSelection'] ?? null;
                    if (! $media || ! is_array($selection)) {
                        throw ValidationException::withMessages(['alt' => 'Ảnh không còn khả dụng trong thư viện công khai.']);
                    }
                    if (($selection['type'] ?? null) !== 'node') {
                        $selection['type'] = 'node';
                        $selection['anchor'] = max(0, (int) ($selection['anchor'] ?? 1) - 1);
                        unset($selection['head']);
                    }
                    $component->runCommands([
                        EditorCommand::make('updateAttributes', arguments: ['image', [
                            'id' => (int) $media->id,
                            'src' => app(MediaUrl::class)->url((int) $media->id),
                            'alt' => trim((string) ($data['alt'] ?? '')),
                        ]]),
                    ], editorSelection: $selection);
                }),
        ];
    }
}
