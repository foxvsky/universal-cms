<?php
namespace App\Filament\Resources\CmsTemplateResource\Pages;
use App\Filament\Resources\CmsTemplateResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {protected static string $resource=CmsTemplateResource::class;protected function mutateFormDataBeforeSave(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('template',$data,$this->record);}}
