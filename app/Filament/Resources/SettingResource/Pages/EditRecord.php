<?php
namespace App\Filament\Resources\SettingResource\Pages;
use App\Filament\Resources\SettingResource;
use App\Cms\Core\Settings;
class EditRecord extends \Filament\Resources\Pages\EditRecord {
 protected static string $resource=SettingResource::class;
 protected function mutateFormDataBeforeSave(array $data):array{return Settings::validate($data);}
}
