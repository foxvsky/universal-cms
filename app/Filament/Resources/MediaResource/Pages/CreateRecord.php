<?php
namespace App\Filament\Resources\MediaResource\Pages;
use App\Filament\Resources\MediaResource;
use App\Models\Media;
use Illuminate\Validation\ValidationException;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {
    protected static string $resource = MediaResource::class;
    protected function handleRecordCreation(array $data): \Illuminate\Database\Eloquent\Model {
        $manager = app(\App\Cms\Media\MediaManager::class);
        $uploads = $data['upload'] ?? null;
        $folderId = isset($data['folder_id']) && $data['folder_id'] !== '' ? (int)$data['folder_id'] : null;
        if (is_array($uploads)) {
            $out = $manager->ingestMany(auth()->user(), $uploads, $folderId, (bool)($data['is_private'] ?? false), $data['alt'] ?? null);
            if (!$out['created']) throw ValidationException::withMessages(['upload' => 'Không có file hợp lệ nào trong số đã tải lên.']);
            return Media::findOrFail($out['created'][0]);
        }
        return $manager->ingest(auth()->user(), (string)$uploads, $data['name'] ?? basename((string)$uploads), $data['alt'] ?? null, (bool)($data['is_private'] ?? false), $folderId, $data['caption'] ?? null, $data['title'] ?? null);
    }
}
