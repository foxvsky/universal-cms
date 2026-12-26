<?php
namespace App\Filament\Resources;
use App\Models\Widget;
use App\Filament\Resources\WidgetResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,FileUpload};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class WidgetResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-squares-2x2';
 protected static \UnitEnum | string | null $navigationGroup='Giao diện';
 protected static ?string $model=Widget::class;
 protected static ?string $modelLabel='Widget';
 protected static ?string $pluralModelLabel='Widget';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('name')->required()->maxLength(100),Select::make('area')->options(['left'=>'Left sidebar','right'=>'Right sidebar','footer'=>'Footer','after-header'=>'After header','before-content'=>'Before content','after-content'=>'After content'])->required(),Select::make('type')->options(['text'=>'Text','products'=>'Sản phẩm','latest_posts'=>'Bài viết','slider'=>'Slider','menu'=>'Menu','form'=>'Form'])->required(),TextInput::make('config.text')->label('Text')->maxLength(500),TextInput::make('config.name')->label('Menu/Slider key')->maxLength(100),TextInput::make('config.limit')->integer()->minValue(1)->maxValue(24)->default(4),Select::make('conditions.locale')->options(['vi'=>'Tiếng Việt','en'=>'English']),Select::make('conditions.content_type')->options(fn()=>app(\App\Cms\Content\TypeRegistry::class)->options()),TextInput::make('conditions.path')->label('Đường dẫn chính xác')->maxLength(240),TextInput::make('sort')->integer()->minValue(0)->default(0),Toggle::make('active')->default(true)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
