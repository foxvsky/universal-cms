<?php
namespace App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {
 protected static string $resource=ProductResource::class;
 public function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}
}
