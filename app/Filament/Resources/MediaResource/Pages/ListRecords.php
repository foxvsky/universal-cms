<?php
namespace App\Filament\Resources\MediaResource\Pages;
use App\Filament\Resources\MediaResource;
use Filament\Actions\Action;
use Filament\Forms\Components\{Select,TextInput};
class ListRecords extends \Filament\Resources\Pages\ListRecords {
    protected static string $resource = MediaResource::class;
    protected function getHeaderActions(): array {
        return [
            Action::make('createFolder')->label('Thư mục mới')->icon('heroicon-o-folder-plus')
                ->form([
                    TextInput::make('name')->label('Tên thư mục')->required()->maxLength(120),
                    Select::make('parent_id')->label('Thư mục cha')->options(fn() => \App\Models\MediaFolder::orderBy('name')->pluck('name', 'id')->toArray())->searchable()->placeholder('Gốc'),
                ])
                ->action(function (array $data) {
                    app(\App\Cms\Media\MediaManager::class)->createFolder(auth()->user(), $data['name'], isset($data['parent_id']) && $data['parent_id'] !== '' ? (int)$data['parent_id'] : null);
                    \Filament\Notifications\Notification::make()->title('Đã tạo thư mục')->success()->send();
                }),
            \Filament\Actions\CreateAction::make()->label('Tải ảnh lên'),
        ];
    }
}
