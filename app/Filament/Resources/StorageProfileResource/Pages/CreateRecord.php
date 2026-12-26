<?php
namespace App\Filament\Resources\StorageProfileResource\Pages;
use App\Filament\Resources\StorageProfileResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {
    protected static string $resource = StorageProfileResource::class;
    protected function mutateFormDataBeforeCreate(array $data): array {
        $data['encrypted_credentials'] = array_filter(['key' => $data['access_key'] ?? null, 'secret' => $data['secret_key'] ?? null], fn($v) => filled($v));
        $data['config_json'] = $data['config_json_text'] ?? null;
        unset($data['access_key'], $data['secret_key'], $data['config_json_text']);
        return $data;
    }
}
