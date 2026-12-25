<?php
namespace App\Filament\Resources\MediaResource\Pages;
use App\Filament\Resources\MediaResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {protected static string $resource=MediaResource::class;protected function handleRecordCreation(array $data):\Illuminate\Database\Eloquent\Model{return app(\App\Cms\Media\MediaManager::class)->ingest(auth()->user(),$data['upload'],$data['name'],$data['alt']??null,(bool)($data['is_private']??false));}}
