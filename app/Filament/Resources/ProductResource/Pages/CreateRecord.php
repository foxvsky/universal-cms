<?php
namespace App\Filament\Resources\ProductResource\Pages;
use App\Filament\Resources\ProductResource;
class CreateRecord extends \Filament\Resources\Pages\CreateRecord {
 protected static string $resource=ProductResource::class;
 protected function handleRecordCreation(array $data):\Illuminate\Database\Eloquent\Model{return app(\App\Cms\Content\ContentService::class)->saveDraft(auth()->user(),'product',$data);}
}
