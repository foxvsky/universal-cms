<?php
namespace App\Filament\Resources\FieldDefinitionResource\Pages;
use App\Filament\Resources\FieldDefinitionResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=FieldDefinitionResource::class;protected function mutateFormDataBeforeCreate(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('field',$data);}}
