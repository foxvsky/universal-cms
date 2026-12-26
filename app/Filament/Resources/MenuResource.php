<?php
namespace App\Filament\Resources;
use App\Models\Menu;
use App\Filament\Resources\MenuResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,FileUpload};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class MenuResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-map';
 protected static \UnitEnum | string | null $navigationGroup='Giao diện';
 protected static ?string $model=Menu::class;
 protected static ?string $modelLabel='Menu';
 protected static ?string $pluralModelLabel='Menu';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('key')->required()->regex('/^[a-z0-9-]+$/')->unique(ignoreRecord:true),TextInput::make('name')->required(),Repeater::make('items')->schema([TextInput::make('label')->required()->maxLength(100),Select::make('content_id')->label('Nội dung')->searchable()->options(fn()=>\App\Models\Content::orderBy('title')->limit(500)->pluck('title','id')),TextInput::make('path')->label('Đường dẫn nội bộ')->regex('~^/(?:[a-z0-9_-]+/)*[a-z0-9_-]*$~D'),Repeater::make('children')->label('Menu con / Mega menu')->schema([TextInput::make('label')->required()->maxLength(100),Select::make('content_id')->options(fn()=>\App\Models\Content::orderBy('title')->limit(500)->pluck('title','id'))->searchable(),TextInput::make('path')->regex('~^/(?:[a-z0-9_-]+/)*[a-z0-9_-]*$~D')])->maxItems(12)])->maxItems(40)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
