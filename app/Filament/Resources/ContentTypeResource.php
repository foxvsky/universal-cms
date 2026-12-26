<?php
namespace App\Filament\Resources;
use App\Models\ContentType;
use App\Filament\Resources\ContentTypeResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,KeyValue,CheckboxList};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class ContentTypeResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-tag';
 protected static \UnitEnum | string | null $navigationGroup='Nội dung';
 protected static ?string $model=ContentType::class;
 protected static ?string $modelLabel='Loại nội dung';
 protected static ?string $pluralModelLabel='Loại nội dung';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('key')->regex('/^[a-z][a-z0-9-]{0,63}$/D')->required()->unique(ignoreRecord:true)->disabled(fn(string $operation)=>$operation==='edit'),TextInput::make('name')->required()->maxLength(100),TextInput::make('pattern')->required()->maxLength(240)->placeholder('/projects/{slug}'),Toggle::make('enabled')->default(true)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
