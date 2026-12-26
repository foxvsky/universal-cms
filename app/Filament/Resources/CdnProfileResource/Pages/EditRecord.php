<?php
namespace App\Filament\Resources\CdnProfileResource\Pages;
use App\Filament\Resources\CdnProfileResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {
    protected static string $resource = CdnProfileResource::class;
    protected function mutateFormDataBeforeSave(array $data): array {
        $credentials = $this->record->encrypted_credentials ?? [];
        if ($data['access_key'] ?? null) $credentials['key'] = $data['access_key'];
        if ($data['secret_key'] ?? null) $credentials['secret'] = $data['secret_key'];
        $data['encrypted_credentials'] = $credentials;
        unset($data['access_key'], $data['secret_key']);
        return $data;
    }
}
