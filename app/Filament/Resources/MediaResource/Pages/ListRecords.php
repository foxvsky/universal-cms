<?php
namespace App\Filament\Resources\MediaResource\Pages;
use App\Filament\Resources\MediaResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=MediaResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
