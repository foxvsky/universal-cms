<?php
namespace App\Filament\Resources\ContentTypeResource\Pages;
use App\Filament\Resources\ContentTypeResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=ContentTypeResource::class;protected function mutateFormDataBeforeCreate(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('type',$data);}}
