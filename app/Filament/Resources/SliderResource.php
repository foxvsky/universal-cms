<?php
namespace App\Filament\Resources;
use App\Models\Slider;
use App\Filament\Resources\SliderResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,FileUpload};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class SliderResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-rectangle-group';
 protected static \UnitEnum | string | null $navigationGroup='Giao diện';
 protected static ?string $model=Slider::class;
 protected static ?string $modelLabel='Slider';
 protected static ?string $pluralModelLabel='Slider';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('key')->required()->regex('/^[a-z0-9-]+$/')->unique(ignoreRecord:true),TextInput::make('name')->required(),Select::make('display_config.source')->options(['manual'=>'Thủ công','product'=>'Sản phẩm','post'=>'Bài viết'])->default('manual'),TextInput::make('display_config.limit')->integer()->minValue(1)->maxValue(24)->default(8),TextInput::make('display_config.desktop')->integer()->minValue(1)->maxValue(4)->default(1),TextInput::make('display_config.tablet')->integer()->minValue(1)->maxValue(4)->default(1),TextInput::make('display_config.mobile')->integer()->minValue(1)->maxValue(2)->default(1),Toggle::make('autoplay')->default(false),TextInput::make('delay')->integer()->minValue(2000)->maxValue(15000)->default(5000),Toggle::make('loop')->default(false),Toggle::make('active')->default(true),Repeater::make('items')->schema([TextInput::make('title')->maxLength(150),Textarea::make('description')->maxLength(500),Select::make('media_id')->options(fn()=>\App\Models\Media::where('is_private',false)->orderByDesc('id')->limit(500)->pluck('name','id'))->searchable()->required(),Select::make('mobile_media_id')->options(fn()=>\App\Models\Media::where('is_private',false)->orderByDesc('id')->limit(500)->pluck('name','id'))->searchable(),TextInput::make('link')->regex('~^/(?:[a-z0-9_-]+/)*[a-z0-9_-]*$~D')])->maxItems(30)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
