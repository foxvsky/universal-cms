<?php
namespace App\Filament\Resources\TermResource\Pages;
use App\Filament\Resources\TermResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=TermResource::class;protected function handleRecordCreation(array $data):\Illuminate\Database\Eloquent\Model{return app(\App\Cms\Content\TaxonomyService::class)->create($data);}}
