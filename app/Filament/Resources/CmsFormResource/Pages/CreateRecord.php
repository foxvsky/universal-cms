<?php
namespace App\Filament\Resources\CmsFormResource\Pages;
use App\Filament\Resources\CmsFormResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=CmsFormResource::class;protected function mutateFormDataBeforeCreate(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('form',$data);}}
