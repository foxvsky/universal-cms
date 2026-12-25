<?php
namespace App\Filament\Resources\PageResource\Pages;
use App\Filament\Resources\PageResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {
 protected static string $resource=PageResource::class;
 protected function handleRecordCreation(array $data):\Illuminate\Database\Eloquent\Model{return app(\App\Cms\Content\ContentService::class)->saveDraft(auth()->user(),'page',$data);}
}
