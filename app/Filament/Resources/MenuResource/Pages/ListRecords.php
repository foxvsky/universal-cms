<?php
namespace App\Filament\Resources\MenuResource\Pages;
use App\Filament\Resources\MenuResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=MenuResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
