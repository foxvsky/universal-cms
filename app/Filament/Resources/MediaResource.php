<?php
namespace App\Filament\Resources;
use App\Models\Media;
use App\Filament\Resources\MediaResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,FileUpload};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\Layout\{Grid,Stack};
use Filament\Tables\Filters\{SelectFilter,TernaryFilter};
use Filament\Actions\{Action,BulkAction,EditAction};
class MediaResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-photo';
 protected static \UnitEnum | string | null $navigationGroup='Thư viện';
 protected static ?string $model=Media::class;
 protected static ?string $modelLabel='Thư viện ảnh';
 protected static ?string $pluralModelLabel='Thư viện ảnh';
 public static function getEloquentQuery():\Illuminate\Database\Eloquent\Builder{return parent::getEloquentQuery()->when(auth()->user()?->role!=='super_admin',fn($q)=>$q->where(fn($s)=>$s->where('is_private',false)->orWhere('owner_id',auth()->id())));}
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('name')->label('Tên')->required(fn(string $operation)=>$operation==='edit')->maxLength(200),TextInput::make('title')->label('Tiêu đề')->maxLength(200),TextInput::make('alt')->label('Alt text')->maxLength(250),TextInput::make('caption')->label('Chú thích')->maxLength(500),Select::make('folder_id')->label('Thư mục')->options(fn()=>\App\Models\MediaFolder::orderBy('name')->pluck('name','id')->toArray())->searchable(),Toggle::make('is_private')->label('Ảnh riêng tư (chỉ chủ sở hữu hoặc super admin)')->default(false)->visible(fn(string $operation)=>$operation==='create'),FileUpload::make('upload')->label('Upload ảnh (có thể chọn nhiều file)')->disk('local')->directory(fn()=> 'staged/'.auth()->id())->visibility('private')->acceptedFileTypes(['image/jpeg','image/png','image/webp'])->maxSize(20480)->multiple()->maxFiles(20)->storeFileNamesIn('original_names')->imageEditor()->required(fn(string $operation)=>$operation==='create')->visible(fn(string $operation)=>$operation==='create')]);}
 public static function table(Table $table):Table{return $table->columns([Grid::make(['default'=>1,'sm'=>2,'xl'=>3])->schema([
   Stack::make([
    \Filament\Tables\Columns\ImageColumn::make('preview')->label('Ảnh')->getStateUsing(fn(Media $record)=>app(\App\Cms\Media\MediaUrl::class)->thumbnailUrl($record,'admin-thumb',true))->imageSize(180)->square(),
    TextColumn::make('name')->label('Tên tệp')->searchable()->limit(36)->tooltip(fn(Media $record)=>$record->name),
    TextColumn::make('title')->label('Tiêu đề')->searchable()->placeholder('Chưa đặt tiêu đề'),
    TextColumn::make('folder.name')->label('Thư mục')->placeholder('Gốc'),
    TextColumn::make('status')->badge()->label('Trạng thái'),
   ])->space(1),
  ])])->paginated([12,24,48,96])->filters([
   SelectFilter::make('folder_id')->label('Thư mục')->options(fn()=>\App\Models\MediaFolder::orderBy('name')->pluck('name','id')->toArray()),
   SelectFilter::make('mime')->label('Định dạng')->options(['image/jpeg'=>'JPG','image/png'=>'PNG','image/webp'=>'WebP']),
   TernaryFilter::make('is_private')->label('Riêng tư'),
  ])->contentGrid(['default'=>2,'md'=>3,'xl'=>4])->recordActions([
   EditAction::make(),
   Action::make('trash')->label('Chuyển vào thùng rác')->icon('heroicon-o-trash')->requiresConfirmation()->visible(fn(Media $record)=>!$record->deleted_at)->action(fn(Media $record)=>app(\App\Cms\Media\MediaManager::class)->trash(auth()->user(),$record)),
   Action::make('restore')->label('Khôi phục')->icon('heroicon-o-arrow-uturn-left')->visible(fn(Media $record)=>(bool)$record->deleted_at)->action(fn(Media $record)=>app(\App\Cms\Media\MediaManager::class)->restore(auth()->user(),$record)),
   Action::make('purge')->label('Xóa vĩnh viễn')->icon('heroicon-o-trash')->color('danger')->requiresConfirmation()->visible(fn(Media $record)=>(bool)$record->deleted_at&&auth()->user()?->role==='super_admin')->action(fn(Media $record)=>app(\App\Cms\Media\MediaManager::class)->purge(auth()->user(),$record)),
 ])->bulkActions([
   BulkAction::make('trashSelected')->label('Chuyển vào thùng rác')->icon('heroicon-o-trash')->requiresConfirmation()->action(function(\Illuminate\Database\Eloquent\Collection $records){
     $out=app(\App\Cms\Media\MediaManager::class)->trashMany(auth()->user(),$records->modelKeys());
     \Filament\Notifications\Notification::make()->title('Đã chuyển '.$out['trashed'].' mục vào thùng rác'.($out['skipped']?' (bỏ qua '.$out['skipped'].' mục đang dùng)':'') )->success()->send();
   }),
 ]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
