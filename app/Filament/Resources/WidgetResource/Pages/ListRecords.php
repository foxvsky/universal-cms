<?php
namespace App\Filament\Resources\WidgetResource\Pages;
use App\Filament\Resources\WidgetResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=WidgetResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
