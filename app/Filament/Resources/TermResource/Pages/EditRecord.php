<?php
namespace App\Filament\Resources\TermResource\Pages;
use App\Filament\Resources\TermResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {protected static string $resource=TermResource::class;protected function mutateFormDataBeforeSave(array $data):array{return app(\App\Cms\Content\TaxonomyService::class)->validate($data,$this->record);}}
