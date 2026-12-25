<?php
namespace App\Filament\Resources\PageResource\Pages;
use App\Filament\Resources\PageResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {
 protected static string $resource=PageResource::class;
 public function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}
}
