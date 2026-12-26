<?php
namespace App\Filament\Resources;
use App\Models\Media;
use App\Filament\Resources\MediaResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,FileUpload};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class MediaResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-photo';
 protected static \UnitEnum | string | null $navigationGroup='Thư viện';
 protected static ?string $model=Media::class;
 protected static ?string $modelLabel='Thư viện ảnh';
 protected static ?string $pluralModelLabel='Thư viện ảnh';
 public static function getEloquentQuery():\Illuminate\Database\Eloquent\Builder{return parent::getEloquentQuery()->when(auth()->user()?->role!=='super_admin',fn($q)=>$q->where(fn($s)=>$s->where('is_private',false)->orWhere('owner_id',auth()->id())));}
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('name')->label('Tên')->required(fn(string $operation)=>$operation==='edit')->maxLength(200),TextInput::make('title')->label('Tiêu đề')->maxLength(200),TextInput::make('alt')->label('Alt text')->maxLength(250),TextInput::make('caption')->label('Chú thích')->maxLength(500),Select::make('folder_id')->label('Thư mục')->options(fn()=>\App\Models\MediaFolder::orderBy('name')->pluck('name','id')->toArray())->searchable(),Toggle::make('is_private')->label('Ảnh riêng tư (chỉ chủ sở hữu hoặc super admin)')->default(false)->visible(fn(string $operation)=>$operation==='create'),FileUpload::make('upload')->label('Upload ảnh (có thể chọn nhiều file)')->disk('local')->directory(fn()=> 'staged/'.auth()->id())->visibility('private')->acceptedFileTypes(['image/jpeg','image/png','image/webp'])->maxSize(20480)->multiple()->maxFiles(20)->required(fn(string $operation)=>$operation==='create')->visible(fn(string $operation)=>$operation==='create')]);}
 public static function table(Table $table):Table{return $table->columns([\Filament\Tables\Columns\ImageColumn::make('preview')->getStateUsing(fn(Media $record)=>route('cms.media',['uuid'=>$record->uuid,'variant'=>'original']))->size(60),TextColumn::make('name')->searchable(),TextColumn::make('title')->searchable()->placeholder('—'),TextColumn::make('caption')->searchable()->placeholder('—')->limit(40),TextColumn::make('folder.name')->label('Thư mục')->placeholder('Gốc'),TextColumn::make('is_private')->badge(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
