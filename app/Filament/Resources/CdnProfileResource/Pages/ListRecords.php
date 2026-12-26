<?php
namespace App\Filament\Resources\CdnProfileResource\Pages;
use App\Filament\Resources\CdnProfileResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=CdnProfileResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
