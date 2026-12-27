<?php
namespace App\Filament\Resources;
use App\Models\Setting;
use App\Filament\Resources\SettingResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,FileUpload};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class SettingResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-cog-6-tooth';
 protected static \UnitEnum | string | null $navigationGroup='Hệ thống';
 protected static ?string $model=Setting::class;
 protected static ?string $modelLabel='Cấu hình hệ thống';
 protected static ?string $pluralModelLabel='Cấu hình hệ thống';
 public static function form(Schema $schema):Schema{return $schema->components([Select::make('key')->label('Mã cấu hình')->options(['site.name'=>'Tên website','site.description'=>'Mô tả SEO mặc định','site.hotline'=>'Hotline','site.footer'=>'Footer','site.cta_label'=>'Nhãn CTA','site.cta_path'=>'Đường dẫn CTA nội bộ','site.home.eyebrow'=>'Dòng giới thiệu trang chủ','media.cdn_url'=>'URL CDN HTTPS','theme.primary'=>'Màu chính','theme.secondary'=>'Màu phụ','theme.radius'=>'Bo góc (px)'])->required()->unique(ignoreRecord:true),Textarea::make('value')->label('Giá trị')->maxLength(1000)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('key')->label('Mã cấu hình')->searchable(),TextColumn::make('updated_at')->label('Cập nhật lúc')->dateTime()->sortable()])->recordActions([EditAction::make()->label('Chỉnh sửa')->visible(fn(Setting $record)=>!\App\Cms\Core\Settings::isCanonicalRouteKey($record->key)),\Filament\Actions\Action::make('reset')->label('Đặt lại mặc định')->visible(fn(Setting $record)=>!\App\Cms\Core\Settings::isCanonicalRouteKey($record->key))->action(fn(\App\Models\Setting $record)=>\App\Cms\Core\Settings::reset($record->key))]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
