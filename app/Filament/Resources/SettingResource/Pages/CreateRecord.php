<?php
namespace App\Filament\Resources\SettingResource\Pages;
use App\Filament\Resources\SettingResource;
use App\Cms\Core\Settings;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {
 protected static string $resource=SettingResource::class;
 protected function mutateFormDataBeforeCreate(array $data):array{return Settings::validate($data);}
}
