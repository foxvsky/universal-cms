<?php
namespace App\Filament\Resources;
use App\Models\Term;
use App\Filament\Resources\TermResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Select,Toggle};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Closure;
class TermResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-tag';
 protected static \UnitEnum | string | null $navigationGroup='Nội dung';
 protected static ?string $model=Term::class;
 protected static ?string $modelLabel='Danh mục và Tags';
 protected static ?string $pluralModelLabel='Danh mục và Tags';
 public static function form(Schema $schema):Schema{return $schema->components([
    Select::make('taxonomy')->label('Phân loại')->options(['product_category'=>'Danh mục sản phẩm','post_category'=>'Danh mục bài viết','tag'=>'Tag','brand'=>'Thương hiệu'])->required(),
    Select::make('parent_id')->label('Danh mục cha')->options(fn(?Term $record)=>Term::query()
        ->when($record, fn($q)=>$q->whereKeyNot($record->id))
        ->orderBy('name')->pluck('name','id'))
        ->searchable()->nullable()
        ->rules([fn(?Term $record): Closure => function (string $attribute, $value, Closure $fail) use ($record) {
            if ($value === null || $value === '') return;
            $term = $record ?? new Term();
            if ($term->wouldCreateCycle((int) $value)) {
                $fail('Danh mục cha không hợp lệ (tạo vòng lặp).');
            }
        }]),
    TextInput::make('name')->label('Tên')->required()->maxLength(120),
    TextInput::make('slug')->label('Slug')->required()->regex('/^[a-z0-9-]+$/')->maxLength(120),
    Toggle::make('noindex')->label('Noindex (không index)')->helperText('Bật nếu danh mục/tag này không nên được index khi có trang public.')->default(false),
 ]);}
 public static function table(Table $table):Table{return $table->columns([
    TextColumn::make('name')->label('Tên')->searchable(),
    TextColumn::make('taxonomy')->label('Phân loại')->badge(),
    TextColumn::make('parent.name')->label('Cha')->placeholder('—'),
    TextColumn::make('noindex')->label('Index')->formatStateUsing(fn($state)=>$state ? 'Noindex' : 'Index')->badge()->color(fn($state)=>$state ? 'warning' : 'success'),
    TextColumn::make('updated_at')->label('Cập nhật')->dateTime()->sortable(),
 ])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
