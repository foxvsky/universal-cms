<?php
namespace App\Filament\Resources\CmsLeadResource\Pages;
use App\Filament\Resources\CmsLeadResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {
 protected static string $resource=CmsLeadResource::class;
 protected function mutateFormDataBeforeFill(array $data):array{$data['details']=json_encode($this->record->payload,JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE);unset($data['payload']);return $data;}
 protected function mutateFormDataBeforeSave(array $data):array{return ['status'=>$data['status']];}
 protected function getHeaderActions():array{return [\Filament\Actions\Action::make('erase')->label('Xóa thông tin cá nhân')->requiresConfirmation()->visible(fn()=>auth()->user()->role==='super_admin')->action(function(){abort_unless(auth()->user()->active&&auth()->user()->role==='super_admin',403);$this->record->delete();$this->redirect(static::getResource()::getUrl('index'));})];}
}
