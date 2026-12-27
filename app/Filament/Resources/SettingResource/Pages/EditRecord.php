<?php
namespace App\Filament\Resources\SettingResource\Pages;
use App\Filament\Resources\SettingResource;
use App\Cms\Core\Settings;
class EditRecord extends \Filament\Resources\Pages\EditRecord {
 protected static string $resource=SettingResource::class;
 protected function mutateFormDataBeforeSave(array $data):array{if(Settings::isCanonicalRouteKey((string)($data['key']??'')))throw \Illuminate\Validation\ValidationException::withMessages(['key'=>'Mẫu canonical chỉ được thay đổi qua dry-run và áp dụng URL.']);return Settings::validate($data);}
}
