<?php
namespace App\Filament\Resources\SettingResource\Pages;
use App\Filament\Resources\SettingResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=SettingResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
