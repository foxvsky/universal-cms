<?php
namespace App\Filament\Resources\CmsRoleResource\Pages;
use App\Filament\Resources\CmsRoleResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=CmsRoleResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
