<?php
namespace App\Filament\Resources;
use App\Models\CmsForm;
use App\Filament\Resources\CmsFormResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,KeyValue,CheckboxList};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class CmsFormResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-clipboard-document-list';
 protected static \UnitEnum | string | null $navigationGroup='Marketing';
 protected static ?string $model=CmsForm::class;
 protected static ?string $modelLabel='Form Builder';
 protected static ?string $pluralModelLabel='Form Builder';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('key')->label('Mã biểu mẫu')->regex('/^[a-z0-9-]{1,64}$/D')->required()->unique(ignoreRecord:true),TextInput::make('name')->label('Tên biểu mẫu')->required()->maxLength(150),Toggle::make('enabled')->label('Đang bật')->default(false),Textarea::make('consent_label')->label('Nội dung đồng ý')->required()->maxLength(500),TextInput::make('retention_days')->label('Thời hạn lưu (ngày)')->integer()->minValue(1)->maxValue(365)->default(90)->required(),Repeater::make('fields')->label('Trường biểu mẫu')->schema([TextInput::make('key')->label('Mã trường')->required()->regex('/^[a-z][a-z0-9_]{0,63}$/D'),TextInput::make('label')->label('Nhãn hiển thị')->required()->maxLength(150),Select::make('type')->label('Loại trường')->options(['text'=>'Văn bản','email'=>'Email','phone'=>'Số điện thoại','textarea'=>'Văn bản dài','number'=>'Số','select'=>'Danh sách chọn'])->required(),KeyValue::make('choices')->label('Các lựa chọn'),Toggle::make('required')->label('Bắt buộc')->default(false)])->minItems(1)->maxItems(25)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->label('Tên biểu mẫu')->searchable(),TextColumn::make('updated_at')->label('Cập nhật lúc')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
