<?php
namespace App\Filament\Resources\CmsFormResource\Pages;
use App\Filament\Resources\CmsFormResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {protected static string $resource=CmsFormResource::class;protected function mutateFormDataBeforeSave(array $data):array{return app(\App\Cms\Core\DefinitionValidator::class)->validate('form',$data,$this->record);}}
