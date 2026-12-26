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
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('key')->regex('/^[a-z0-9-]{1,64}$/D')->required()->unique(ignoreRecord:true),TextInput::make('name')->required()->maxLength(150),Toggle::make('enabled')->default(false),Textarea::make('consent_label')->required()->maxLength(500),TextInput::make('retention_days')->integer()->minValue(1)->maxValue(365)->default(90)->required(),Repeater::make('fields')->schema([TextInput::make('key')->required()->regex('/^[a-z][a-z0-9_]{0,63}$/D'),TextInput::make('label')->required()->maxLength(150),Select::make('type')->options(['text'=>'Text','email'=>'Email','phone'=>'Phone','textarea'=>'Textarea','number'=>'Number','select'=>'Select'])->required(),KeyValue::make('choices'),Toggle::make('required')->default(false)])->minItems(1)->maxItems(25)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
