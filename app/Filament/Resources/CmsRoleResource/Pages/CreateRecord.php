<?php
namespace App\Filament\Resources\CmsRoleResource\Pages;
use App\Filament\Resources\CmsRoleResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=CmsRoleResource::class;protected function mutateFormDataBeforeCreate(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('role',$data);}}
