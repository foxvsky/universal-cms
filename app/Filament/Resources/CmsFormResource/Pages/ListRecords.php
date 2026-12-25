<?php
namespace App\Filament\Resources\CmsFormResource\Pages;
use App\Filament\Resources\CmsFormResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=CmsFormResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
