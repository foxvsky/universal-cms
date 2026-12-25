<?php
namespace App\Filament\Resources\FieldDefinitionResource\Pages;
use App\Filament\Resources\FieldDefinitionResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {protected static string $resource=FieldDefinitionResource::class;protected function mutateFormDataBeforeSave(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('field',$data,$this->record);}}
