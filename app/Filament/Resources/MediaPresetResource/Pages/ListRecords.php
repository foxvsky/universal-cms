<?php
namespace App\Filament\Resources\MediaPresetResource\Pages;
use App\Filament\Resources\MediaPresetResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=MediaPresetResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
