<?php
namespace App\Filament\Resources;
use App\Models\CdnProfile;
use App\Filament\Resources\CdnProfileResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Select,Toggle};
use Filament\Tables\Table;
use Filament\Tables\Columns\{TextColumn,IconColumn};
use Filament\Actions\EditAction;
class CdnProfileResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-globe-alt';
 protected static \UnitEnum | string | null $navigationGroup='Hệ thống';
 protected static ?string $model=CdnProfile::class;
 protected static ?string $modelLabel='Cấu hình CDN';
 protected static ?string $pluralModelLabel='Cấu hình CDN';
 public static function form(Schema $schema):Schema{return $schema->components([
   TextInput::make('key')->label('Khóa')->required()->maxLength(64)->regex('/^[a-z0-9_-]+$/')->unique(ignoreRecord:true),
   Select::make('storage_profile_id')->label('Kho lưu trữ')->options(fn()=>\App\Models\StorageProfile::pluck('key','id'))->searchable()->required(),
   Select::make('driver')->label('Nhà cung cấp')->options(['cloudfront'=>'CloudFront','custom'=>'CDN tùy chỉnh','bunny'=>'Bunny'])->required()->default('custom'),
   TextInput::make('base_url')->label('URL cơ sở (HTTPS)')->required()->maxLength(1000)->regex('~^https://[a-z0-9.-]+(?::443)?(?:/[a-zA-Z0-9/_-]*)?/?$~'),
   Toggle::make('active')->label('Kích hoạt')->default(true),
   TextInput::make('access_key')->label('Access key')->password()->revealable(false)->maxLength(255)->dehydrated(fn($state)=>filled($state))->helperText('Chỉ ghi, không hiển thị lại.'),
   TextInput::make('secret_key')->label('Secret key')->password()->revealable(false)->maxLength(255)->dehydrated(fn($state)=>filled($state))->helperText('Chỉ ghi, không hiển thị lại.'),
 ]);}
 public static function table(Table $table):Table{return $table->columns([
   TextColumn::make('key')->label('Khóa')->searchable(),
   TextColumn::make('driver')->label('Driver')->badge(),
   TextColumn::make('base_url')->label('Base URL')->limit(50),
   TextColumn::make('storageProfile.key')->label('Storage'),
   IconColumn::make('active')->label('Kích hoạt')->boolean(),
 ])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
