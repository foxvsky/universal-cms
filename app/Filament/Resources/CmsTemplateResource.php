<?php
namespace App\Filament\Resources;
use App\Models\CmsTemplate;
use App\Filament\Resources\CmsTemplateResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,KeyValue,CheckboxList};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class CmsTemplateResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-rectangle-group';
 protected static \UnitEnum | string | null $navigationGroup='Marketing';
 protected static ?string $model=CmsTemplate::class;
 protected static ?string $modelLabel='Template Builder';
 protected static ?string $pluralModelLabel='Template Builder';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('key')->regex('/^[a-z0-9-]{1,64}$/D')->required()->unique(ignoreRecord:true)->disabled(fn(string $operation)=>$operation==='edit'),TextInput::make('name')->required()->maxLength(100),\App\Filament\Support\Fields::builder()]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
