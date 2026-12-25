<?php
namespace App\Filament\Resources\ContentTypeResource\Pages;
use App\Filament\Resources\ContentTypeResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {protected static string $resource=ContentTypeResource::class;protected function mutateFormDataBeforeSave(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('type',$data,$this->record);}}
