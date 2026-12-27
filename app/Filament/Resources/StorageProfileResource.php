<?php
namespace App\Filament\Resources;
use App\Models\StorageProfile;
use App\Filament\Resources\StorageProfileResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Select,Toggle,Textarea};
use Filament\Tables\Table;
use Filament\Tables\Columns\{TextColumn,IconColumn};
use Filament\Actions\{Action,EditAction};
class StorageProfileResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-cog-6-tooth';
 protected static \UnitEnum | string | null $navigationGroup='Hệ thống';
 protected static ?string $model=StorageProfile::class;
 protected static ?string $modelLabel='Kho lưu trữ';
 protected static ?string $pluralModelLabel='Kho lưu trữ';
 public static function form(Schema $schema):Schema{return $schema->components([
   TextInput::make('key')->label('Khóa')->required()->maxLength(64)->regex('/^[a-z0-9_-]+$/')->unique(ignoreRecord:true),
   Select::make('driver')->label('Loại lưu trữ')->options(['local'=>'Máy chủ','s3'=>'S3 / tương thích S3'])->required()->default('local'),
   Select::make('assigned_module')->label('Gán cho module')->options(['media'=>'Thư viện'])->placeholder('Chưa gán'),
   Toggle::make('active')->label('Kích hoạt')->default(true),
   Textarea::make('config_json_text')->label('Cấu hình JSON (bucket, endpoint, region...)')->rows(3)
     ->afterStateHydrated(fn($component,$state,$record)=>$component->state($record?->config_json?json_encode($record->config_json,JSON_UNESCAPED_SLASHES|JSON_PRETTY_PRINT):$state))
     ->dehydrateStateUsing(fn($state)=>$state?json_decode((string)$state,true):null)
     ->helperText('Chỉ chứa cấu hình không nhạy cảm. Không nhập secret vào đây.'),
   TextInput::make('access_key')->label('Access key')->password()->revealable(false)->maxLength(255)->dehydrated(fn($state)=>filled($state))->helperText('Chỉ ghi, không hiển thị lại. Để trống nếu không đổi.'),
   TextInput::make('secret_key')->label('Secret key')->password()->revealable(false)->maxLength(255)->dehydrated(fn($state)=>filled($state))->helperText('Chỉ ghi, không hiển thị lại. Để trống nếu không đổi.'),
 ]);}
 public static function table(Table $table):Table{return $table->columns([
   TextColumn::make('key')->label('Khóa')->searchable(),
   TextColumn::make('driver')->label('Driver')->badge(),
   TextColumn::make('assigned_module')->label('Module')->placeholder('—'),
   IconColumn::make('active')->label('Kích hoạt')->boolean(),
   TextColumn::make('updated_at')->dateTime()->sortable(),
 ])->recordActions([
   EditAction::make(),
   Action::make('test')->label('Test kết nối')->icon('heroicon-o-signal')->action(function(StorageProfile $record){
     $resolver=app(\App\Cms\Storage\StorageProfileResolver::class);
     $ok=app(\App\Cms\Storage\StorageConnectionTester::class)->test(\Illuminate\Support\Facades\Storage::disk($resolver->register($record)));
     \Filament\Notifications\Notification::make()->title($ok?'Kết nối thành công':'Kết nối thất bại')->{$ok?'success':'danger'}()->send();
   }),
 ]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
