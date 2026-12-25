<?php
namespace App\Filament\Resources\CustomContentResource\Pages;
use App\Filament\Resources\CustomContentResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {
 protected static string $resource=CustomContentResource::class;
 public function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}
}
