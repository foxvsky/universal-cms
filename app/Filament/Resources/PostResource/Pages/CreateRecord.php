<?php
namespace App\Filament\Resources\PostResource\Pages;
use App\Filament\Resources\PostResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {
 protected static string $resource=PostResource::class;
 protected function handleRecordCreation(array $data):\Illuminate\Database\Eloquent\Model{return app(\App\Cms\Content\ContentService::class)->saveDraft(auth()->user(),'post',$data);}
}
