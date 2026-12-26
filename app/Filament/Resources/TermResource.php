<?php
namespace App\Filament\Resources;
use App\Models\Term;
use App\Filament\Resources\TermResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,Toggle,Repeater,FileUpload};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class TermResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-tag';
 protected static \UnitEnum | string | null $navigationGroup='Nội dung';
 protected static ?string $model=Term::class;
 protected static ?string $modelLabel='Danh mục và Tags';
 protected static ?string $pluralModelLabel='Danh mục và Tags';
 public static function form(Schema $schema):Schema{return $schema->components([Select::make('taxonomy')->options(['product_category'=>'Danh mục sản phẩm','post_category'=>'Danh mục bài viết','tag'=>'Tag','brand'=>'Thương hiệu'])->required(),Select::make('parent_id')->options(fn()=>Term::orderBy('name')->pluck('name','id'))->searchable(),TextInput::make('name')->required()->maxLength(120),TextInput::make('slug')->required()->regex('/^[a-z0-9-]+$/')->maxLength(120)]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('name')->searchable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
