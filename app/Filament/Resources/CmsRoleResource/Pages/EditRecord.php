<?php
namespace App\Filament\Resources\CmsRoleResource\Pages;
use App\Filament\Resources\CmsRoleResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {protected static string $resource=CmsRoleResource::class;protected function mutateFormDataBeforeSave(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('role',$data,$this->record);}}
