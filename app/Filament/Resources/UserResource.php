<?php
namespace App\Filament\Resources;
use App\Models\User;
use App\Filament\Resources\UserResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,FileUpload};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class UserResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-users';
 protected static \UnitEnum | string | null $navigationGroup='Hệ thống';
 protected static ?string $model=User::class;
 protected static ?string $modelLabel='Tài khoản';
 protected static ?string $pluralModelLabel='Tài khoản';
 public static function form(Schema $schema):Schema{return $schema->components([TextInput::make('name')->required()->maxLength(100),TextInput::make('email')->email()->required()->unique(ignoreRecord:true),TextInput::make('password')->password()->minLength(12)->required(fn(string $operation)=>$operation==='create')->dehydrated(fn($state)=>filled($state)),Select::make('role')->options(['admin'=>'Admin','editor'=>'Editor','seo'=>'SEO Manager'])->required(),Select::make('cms_role_id')->label('Vai trò tùy chỉnh (ghi đè vai trò mặc định)')->options(fn()=>\App\Models\CmsRole::pluck('name','id')),Toggle::make('active')->default(true)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
