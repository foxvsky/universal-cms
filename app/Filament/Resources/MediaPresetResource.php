<?php
namespace App\Filament\Resources;
use App\Models\MediaPreset;
use App\Filament\Resources\MediaPresetResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,FileUpload};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class MediaPresetResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-squares-2x2';
 protected static \UnitEnum | string | null $navigationGroup='Thư viện';
 protected static ?string $model=MediaPreset::class;
 protected static ?string $modelLabel='Cấu hình ảnh thu nhỏ';
 protected static ?string $pluralModelLabel='Cấu hình ảnh thu nhỏ';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('key')->label('Mã cấu hình')->required()->regex('/^[a-z0-9-]+$/')->maxLength(60)->unique(ignoreRecord:true),TextInput::make('width')->label('Chiều rộng (px)')->numeric()->integer()->minValue(1)->maxValue(2000)->required(),TextInput::make('height')->label('Chiều cao (px)')->numeric()->integer()->minValue(1)->maxValue(2000)->required(),Select::make('mode')->label('Cách hiển thị')->options(['cover'=>'Cắt vừa khung','contain'=>'Hiển thị toàn ảnh','stretch'=>'Kéo giãn'])->default('cover')->required(),TextInput::make('quality')->label('Chất lượng')->integer()->minValue(30)->maxValue(100)->default(85)->required(),Select::make('format')->label('Định dạng')->options(['auto'=>'Tự động','webp'=>'WebP','avif'=>'AVIF','jpeg'=>'JPEG','png'=>'PNG'])->default('auto')->required(),Select::make('watermark_media_id')->label('Ảnh đóng dấu')->options(fn()=>\App\Models\Media::where('is_private',false)->orderByDesc('id')->limit(500)->pluck('name','id'))->searchable(),Toggle::make('auto')->label('Tự tạo khi tải lên')->default(true)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('key')->searchable(),TextColumn::make('format')->badge(),TextColumn::make('version')->label('Phiên bản'),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([
   EditAction::make(),
   \Filament\Actions\Action::make('regenerate')->label('Tạo lại thumbnail')->icon('heroicon-o-arrow-path')->requiresConfirmation()->action(function(\App\Models\MediaPreset $record){
     $count=app(\App\Cms\Media\ThumbnailService::class)->regenerateAll($record);
     \Filament\Notifications\Notification::make()->title('Đã xếp hàng tạo lại cho '.$count.' media')->success()->send();
   }),
 ]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
