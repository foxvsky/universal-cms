<?php
namespace App\Filament\Resources\StorageProfileResource\Pages;
use App\Filament\Resources\StorageProfileResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {
    protected static string $resource = StorageProfileResource::class;
    protected function mutateFormDataBeforeSave(array $data): array {
        $credentials = $this->record->encrypted_credentials ?? [];
        if ($data['access_key'] ?? null) $credentials['key'] = $data['access_key'];
        if ($data['secret_key'] ?? null) $credentials['secret'] = $data['secret_key'];
        $data['encrypted_credentials'] = $credentials;
        $data['config_json'] = $data['config_json_text'] ?? null;
        unset($data['access_key'], $data['secret_key'], $data['config_json_text']);
        return $data;
    }
}
