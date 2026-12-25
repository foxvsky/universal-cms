<?php
namespace App\Filament\Resources\FieldDefinitionResource\Pages;
use App\Filament\Resources\FieldDefinitionResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=FieldDefinitionResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
