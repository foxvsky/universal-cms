<?php
namespace App\Filament\Resources\MediaResource\Pages;
use App\Filament\Resources\MediaResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {protected static string $resource=MediaResource::class;protected function mutateFormDataBeforeSave(array $data):array{return array_intersect_key($data,array_flip(['name','alt']));}}
