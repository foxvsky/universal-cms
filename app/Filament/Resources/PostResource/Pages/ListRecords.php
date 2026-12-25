<?php
namespace App\Filament\Resources\PostResource\Pages;
use App\Filament\Resources\PostResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {
 protected static string $resource=PostResource::class;
 public function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}
}
