<?php
namespace App\Filament\Resources\TermResource\Pages;
use App\Filament\Resources\TermResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=TermResource::class;protected function mutateFormDataBeforeCreate(array $data):array{return app(\App\Cms\Content\TaxonomyService::class)->validate($data,null);}}
