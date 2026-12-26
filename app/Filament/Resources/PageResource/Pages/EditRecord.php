<?php
namespace App\Filament\Resources\PageResource\Pages;
use App\Filament\Resources\PageResource;
class EditRecord extends \Filament\Resources\Pages\EditRecord {
 protected static string $resource=PageResource::class;
 protected function mutateFormDataBeforeFill(array $data): array {
    return app(\App\Cms\Content\ContentDetails::class)->formData($this->record,$data);
 }
 protected function handleRecordUpdate(\Illuminate\Database\Eloquent\Model $record,array $data):\Illuminate\Database\Eloquent\Model{
    $updated=app(\App\Cms\Content\ContentService::class)->saveDraft(auth()->user(),'page',$data,$record,(int)($data['lock_version']??-1));
    $this->data['lock_version']=$updated->lock_version;
    return $updated;
 }
 protected function getHeaderActions():array{return [
 \Filament\Actions\Action::make('review')->label('Gửi duyệt')->visible(fn()=>auth()->user()->allows('content.write'))->action(fn()=>app(\App\Cms\Content\ContentService::class)->submit(auth()->user(),$this->record)),
 \Filament\Actions\Action::make('schedule')->label('Lên lịch')->visible(fn()=>auth()->user()->allows('content.publish'))->schema([\Filament\Forms\Components\DateTimePicker::make('date')->required()])->action(fn(array $data)=>app(\App\Cms\Content\ContentService::class)->schedule(auth()->user(),$this->record,$data['date'])),
 \Filament\Actions\Action::make('restoreRevision')->label('Khôi phục bản nháp')->visible(fn()=>auth()->user()->allows('content.write'))->schema([\Filament\Forms\Components\Select::make('revision_id')->options(fn()=> $this->record->revisions()->orderByDesc('revision_no')->pluck('revision_no','id'))->required()])->action(function(array $data){app(\App\Cms\Content\ContentService::class)->restore(auth()->user(),$this->record,(int)$data['revision_id']);$this->redirect(static::getResource()::getUrl('edit',['record'=>$this->record]));}),
 
 \Filament\Actions\Action::make('publish')->label('Xuất bản bản nháp đã lưu')->visible(fn()=>auth()->user()->allows('content.publish'))->requiresConfirmation()->action(function(){app(\App\Cms\Content\ContentService::class)->publish(auth()->user(),$this->record);\Filament\Notifications\Notification::make()->title('Đã xuất bản')->success()->send();}),
 \Filament\Actions\Action::make('setHomepage')->label('Đặt làm homepage')->visible(fn()=>auth()->user()->allows('content.publish') && $this->record->type==='page')->requiresConfirmation()->modalDescription(fn()=> 'Đặt trang này làm homepage cho locale '.($this->record->locale ?? app()->getLocale()).'. Trang phải đã xuất bản và là trang gốc.')->action(function(){try { app(\App\Cms\Content\ContentService::class)->setHomepage(auth()->user(),$this->record); \Filament\Notifications\Notification::make()->title('Đã đặt làm homepage')->success()->send(); $this->refreshFormData(['locale']); } catch (\Illuminate\Validation\ValidationException $e) { \Filament\Notifications\Notification::make()->title(collect($e->errors())->flatten()->first() ?: 'Không thể đặt homepage')->danger()->send(); } }),
 \Filament\Actions\Action::make('unpublish')->label('Gỡ xuất bản')->visible(fn()=>auth()->user()->allows('content.publish'))->schema([
    \Filament\Forms\Components\Select::make('replacement_homepage_id')->label('Homepage thay thế (nếu trang này đang là homepage)')->options(fn()=>\Illuminate\Support\Facades\DB::table('contents')
        ->join('published_contents','published_contents.content_id','=','contents.id')
        ->join('pages','pages.content_id','=','contents.id')
        ->where('contents.type','page')
        ->whereNull('pages.parent_id')
        ->where('contents.id','!=',$this->record->id)
        ->orderBy('contents.title')
        ->pluck('contents.title','contents.id'))->searchable()->helperText('Chỉ cần chọn khi trang đang là homepage của một locale. Chỉ hiển thị trang gốc đã xuất bản.')
 ])->requiresConfirmation()->action(function(array $data){try { app(\App\Cms\Content\ContentService::class)->unpublish(auth()->user(),$this->record, isset($data['replacement_homepage_id']) && $data['replacement_homepage_id'] ? (int)$data['replacement_homepage_id'] : null); \Filament\Notifications\Notification::make()->title('Đã gỡ xuất bản')->success()->send(); } catch (\Illuminate\Validation\ValidationException $e) { \Filament\Notifications\Notification::make()->title(collect($e->errors())->flatten()->first() ?: 'Không thể gỡ xuất bản')->danger()->send(); } })
 ];}
}
