<?php
namespace App\Filament\Resources\CmsTemplateResource\Pages;
use App\Filament\Resources\CmsTemplateResource;
class ListRecords extends \Filament\Resources\Pages\ListRecords {protected static string $resource=CmsTemplateResource::class;protected function getHeaderActions():array{return [\Filament\Actions\CreateAction::make()];}}
