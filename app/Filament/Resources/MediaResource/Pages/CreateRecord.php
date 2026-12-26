<?php
namespace App\Filament\Resources\MediaResource\Pages;
use App\Filament\Resources\MediaResource;
use Filament\Notifications\Notification;
use Illuminate\Validation\ValidationException;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {
    protected static string $resource = MediaResource::class;

    public function create(bool $another = false): void {
        $data = $this->form->getState();
        $uploads = $data['upload'] ?? null;
        if (!is_array($uploads)) {
            parent::create($another);
            return;
        }
        // Batch path (AC13): report per-file outcomes accurately and return to the library;
        // never pretend the first created record represents the whole batch.
        $folderId = isset($data['folder_id']) && $data['folder_id'] !== '' ? (int)$data['folder_id'] : null;
        $out = app(\App\Cms\Media\MediaManager::class)->ingestMany(
            auth()->user(), $uploads, $folderId,
            (bool)($data['is_private'] ?? false), $data['alt'] ?? null,
            is_array($data['original_names'] ?? null) ? $data['original_names'] : []
        );
        $created = count($out['created']);
        $failedNames = array_values(array_map(fn($r) => $r['name'] ?? 'file', array_filter($out['results'], fn($r) => !$r['ok'])));
        $notification = Notification::make()
            ->title($created > 0 ? "Đã tải lên {$created} ảnh" : 'Không tải lên được ảnh nào')
            ->body($failedNames ? 'Thất bại: ' . implode(', ', $failedNames) : 'Tất cả file đều tải lên thành công.');
        $created > 0 && !$failedNames ? $notification->success()->send() : ($created > 0 ? $notification->warning()->send() : $notification->danger()->send());
        if ($created > 0) {
            $this->redirect(MediaResource::getUrl('index'));
        }
    }

    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model {
        $uploads = $data['upload'] ?? null;
        if (is_array($uploads)) {
            throw ValidationException::withMessages(['upload' => 'Batch upload phải được xử lý qua luồng tạo hàng loạt.']);
        }
        $folderId = isset($data['folder_id']) && $data['folder_id'] !== '' ? (int)$data['folder_id'] : null;
        $names = is_array($data['original_names'] ?? null) ? $data['original_names'] : [];
        $name = $data['name'] ?? ($names[(string)$uploads] ?? basename((string)$uploads));
        return app(\App\Cms\Media\MediaManager::class)->ingest(auth()->user(), (string)$uploads, $name, $data['alt'] ?? null, (bool)($data['is_private'] ?? false), $folderId, $data['caption'] ?? null, $data['title'] ?? null);
    }
}
