<?php
namespace App\Filament\Resources\TermResource\Pages;
use App\Filament\Resources\TermResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=TermResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
