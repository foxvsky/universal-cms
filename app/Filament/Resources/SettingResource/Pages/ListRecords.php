<?php
namespace App\Filament\Resources\SettingResource\Pages;
use App\Filament\Resources\SettingResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=SettingResource::class;protected function getHeaderActions():array{return [\Filament\Actions\Action::make('configure')->label('Cài đặt theo nhóm')->icon('heroicon-o-adjustments-horizontal')->url(\App\Filament\Pages\ManageSettings::getUrl()),\Filament\Actions\CreateAction::make()->label('Thêm khóa')];}}
