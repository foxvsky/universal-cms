<?php
namespace App\Filament\Resources\CustomContentResource\Pages;
use App\Filament\Resources\CustomContentResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {
 protected static string $resource=CustomContentResource::class;
 protected function handleRecordCreation(array $data):\Illuminate\Database\Eloquent\Model{return app(\App\Cms\Content\ContentService::class)->saveDraft(auth()->user(),(string)($data['type']??''),$data);}
}
