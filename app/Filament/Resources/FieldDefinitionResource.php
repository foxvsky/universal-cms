<?php
namespace App\Filament\Resources;
use App\Models\FieldDefinition;
use App\Filament\Resources\FieldDefinitionResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,KeyValue};
use Filament\Schemas\Components\Section;
use Filament\Tables\Table;
use Filament\Tables\Columns\{TextColumn,IconColumn};
use Filament\Actions\EditAction;
class FieldDefinitionResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-adjustments-horizontal';
 protected static \UnitEnum | string | null $navigationGroup='Hệ thống';
 protected static ?string $model=FieldDefinition::class;
 protected static ?string $modelLabel='Trường tùy chỉnh';
 protected static ?string $pluralModelLabel='Trường tùy chỉnh';
 public static function form(Schema $schema):Schema{return $schema->components([
    Select::make('content_type')->label('Loại nội dung')->options(fn()=>app(\App\Cms\Content\TypeRegistry::class)->options())->required()->disabled(fn(string $operation)=>$operation==='edit'),
    TextInput::make('key')->label('Key')->regex('/^[a-z][a-z0-9_]{0,63}$/D')->helperText('Chữ thường, số, gạch dưới; không đổi sau khi tạo.')->required()->disabled(fn(string $operation)=>$operation==='edit'),
    TextInput::make('label')->label('Nhãn')->required()->maxLength(150),
    TextInput::make('group_name')->label('Nhóm')->maxLength(100)->helperText('Tên nhóm hiển thị (tùy chọn).'),
    Select::make('field_type')->label('Kiểu trường')->options(['text'=>'Text','textarea'=>'Textarea','number'=>'Number','boolean'=>'Boolean','select'=>'Select','date'=>'Date','media'=>'Media','url'=>'URL','email'=>'Email'])->required()->disabled(fn(string $operation)=>$operation==='edit'),
    TextInput::make('default_value')->label('Giá trị mặc định')->maxLength(2000)->helperText('Áp dụng khi field bị thiếu lúc lưu.'),
    KeyValue::make('choices')->label('Tùy chọn (key => label)')->helperText('Dùng cho kiểu Select.')->columnSpanFull(),
    Toggle::make('required')->label('Bắt buộc')->default(false),
    Toggle::make('is_public')->label('Public')->default(true),
    Toggle::make('is_translatable')->label('Dịch theo ngôn ngữ')->default(true),
    Toggle::make('is_filterable')->label('Cho phép lọc')->default(true),
    Toggle::make('is_searchable')->label('Cho phép tìm kiếm')->default(false),
    Toggle::make('show_in_listing')->label('Hiện ở listing')->default(false),
    Toggle::make('show_in_detail')->label('Hiện ở chi tiết')->default(true),
    TextInput::make('sort')->label('Thứ tự')->integer()->minValue(0)->default(0),
    Section::make('Điều kiện bắt buộc (nâng cao)')->description('Khi điều kiện khớp, field này sẽ bắt buộc. Bỏ trống để không dùng.')->schema([
        TextInput::make('conditions.required_when.field')->label('Field key phụ thuộc')->regex('/^[a-z][a-z0-9_]{0,63}$/D')->helperText('Key của field cùng content type.'),
        Select::make('conditions.required_when.operator')->label('Toán tử')->options(['equals'=>'Bằng','not_equals'=>'Khác','in'=>'Thuộc danh sách','not_in'=>'Không thuộc danh sách','filled'=>'Có giá trị','empty'=>'Rỗng']),
        TextInput::make('conditions.required_when.value')->label('Giá trị so sánh')->helperText('Với in/not_in, nhập JSON array, ví dụ ["a","b"].'),
    ])->columns(3)->collapsible()->collapsed(),
 ]);}
 public static function table(Table $table):Table{return $table->columns([
    TextColumn::make('content_type')->label('Loại')->badge()->sortable(),
    TextColumn::make('group_name')->label('Nhóm')->placeholder('—')->toggleable(),
    TextColumn::make('key')->label('Key')->searchable()->copyable(),
    TextColumn::make('label')->label('Nhãn')->searchable(),
    TextColumn::make('field_type')->label('Kiểu')->badge(),
    IconColumn::make('required')->label('Bắt buộc')->boolean(),
    IconColumn::make('is_filterable')->label('Lọc')->boolean()->toggleable(),
    IconColumn::make('show_in_listing')->label('Listing')->boolean()->toggleable(),
    TextColumn::make('updated_at')->label('Cập nhật')->dateTime()->sortable(),
 ])->defaultSort('content_type')->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
