<?php
namespace App\Filament\Resources\CmsTemplateResource\Pages;
use App\Filament\Resources\CmsTemplateResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=CmsTemplateResource::class;protected function mutateFormDataBeforeCreate(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('template',$data);}}
