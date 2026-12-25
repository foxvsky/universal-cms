<?php
namespace App\Filament\Resources\ContentTypeResource\Pages;
use App\Filament\Resources\ContentTypeResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=ContentTypeResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
