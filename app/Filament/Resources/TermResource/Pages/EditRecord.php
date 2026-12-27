<?php
namespace App\Filament\Resources\TermResource\Pages;
use App\Filament\Resources\TermResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {protected static string $resource=TermResource::class;protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record,array $data):\Illuminate\Database\Eloquent\Model{return app(\App\Cms\Content\TaxonomyService::class)->update($record,$data);}}
