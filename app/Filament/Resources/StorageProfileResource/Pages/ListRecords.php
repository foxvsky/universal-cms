<?php
namespace App\Filament\Resources\StorageProfileResource\Pages;
use App\Filament\Resources\StorageProfileResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=StorageProfileResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
