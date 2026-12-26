<?php
namespace App\Filament\Resources;
use App\Models\CmsRole;
use App\Filament\Resources\CmsRoleResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,KeyValue,CheckboxList};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class CmsRoleResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-shield-check';
 protected static \UnitEnum | string | null $navigationGroup='Hệ thống';
 protected static ?string $model=CmsRole::class;
 protected static ?string $modelLabel='Vai trò tùy chỉnh';
 protected static ?string $pluralModelLabel='Vai trò tùy chỉnh';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('key')->regex('/^[a-z0-9-]{1,64}$/D')->required()->unique(ignoreRecord:true),TextInput::make('name')->required()->maxLength(100),CheckboxList::make('permissions')->options(array_combine(config('cms.assignable_permissions'),config('cms.assignable_permissions')))->columns(2)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
