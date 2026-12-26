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
 protected static ?string $modelLabel='Thumbnail preset';
 protected static ?string $pluralModelLabel='Thumbnail preset';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('key')->required()->regex('/^[a-z0-9-]+$/')->maxLength(60)->unique(ignoreRecord:true),TextInput::make('width')->numeric()->integer()->minValue(1)->maxValue(2000)->required(),TextInput::make('height')->numeric()->integer()->minValue(1)->maxValue(2000)->required(),Select::make('mode')->options(['cover'=>'Cover','contain'=>'Contain'])->default('cover')->required(),TextInput::make('quality')->integer()->minValue(30)->maxValue(100)->default(85)->required()]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('key')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
