<?php
namespace App\Filament\Resources\CdnProfileResource\Pages;
use App\Filament\Resources\CdnProfileResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {
    protected static string $resource = CdnProfileResource::class;
    protected function mutateFormDataBeforeCreate(array $data): array {
        $data['encrypted_credentials'] = array_filter(['key' => $data['access_key'] ?? null, 'secret' => $data['secret_key'] ?? null], fn($v) => filled($v));
        unset($data['access_key'], $data['secret_key']);
        return $data;
    }
}
