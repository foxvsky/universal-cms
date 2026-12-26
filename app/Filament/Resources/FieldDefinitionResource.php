<?php
namespace App\Filament\Resources;
use App\Models\FieldDefinition;
use App\Filament\Resources\FieldDefinitionResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,KeyValue,CheckboxList};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class FieldDefinitionResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-adjustments-horizontal';
 protected static \UnitEnum | string | null $navigationGroup='Hệ thống';
 protected static ?string $model=FieldDefinition::class;
 protected static ?string $modelLabel='Custom Fields';
 protected static ?string $pluralModelLabel='Custom Fields';
 public static function form(Schema $schema):Schema{return $schema->components([Select::make('content_type')->options(fn()=>app(\App\Cms\Content\TypeRegistry::class)->options())->required()->disabled(fn(string $operation)=>$operation==='edit'),TextInput::make('key')->regex('/^[a-z][a-z0-9_]{0,63}$/D')->required()->disabled(fn(string $operation)=>$operation==='edit'),TextInput::make('label')->required()->maxLength(150),Select::make('field_type')->options(['text'=>'Text','textarea'=>'Textarea','number'=>'Number','boolean'=>'Boolean','select'=>'Select','date'=>'Date','media'=>'Media'])->required()->disabled(fn(string $operation)=>$operation==='edit'),KeyValue::make('choices')->label('Tùy chọn key => label'),Toggle::make('required')->default(false),Toggle::make('is_public')->default(true),TextInput::make('sort')->integer()->minValue(0)->default(0)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('label')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
