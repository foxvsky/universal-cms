<?php
namespace App\Filament\Resources;
use App\Filament\Resources\PageResource\Pages;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
class PageResource extends ContentBaseResource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-document';
 protected static \UnitEnum | string | null $navigationGroup='Nội dung';
 protected static ?string $slug='pages';
 protected static ?string $modelLabel='Trang';
 protected static ?string $pluralModelLabel='Trang';
 public static function contentType():string{return 'page';}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}

 public static function table(Table $table):Table {
    return $table
    ->modifyQueryUsing(fn(Builder $query)=>$query->leftJoin('pages as p','p.content_id','=','contents.id')->leftJoin('contents as parent','parent.id','=','p.parent_id')->select('contents.*')->selectRaw('parent.title as parent_title'))
    ->columns([
        TextColumn::make('title')->label('Tiêu đề')->searchable()->description(fn($record)=>$record->parent_title ? ('Cha: '.$record->parent_title) : null),
        TextColumn::make('slug'),
        TextColumn::make('locale'),
        TextColumn::make('homepage_locales')->label('Homepage')->state(fn($record)=>($v=DB::table('cms_homepages')->where('content_id',$record->id)->pluck('locale')->implode(', ')) !== '' ? $v : null)->badge()->color('success')->placeholder('-'),
        TextColumn::make('workflow')->badge(),
        TextColumn::make('published_at')->label('Xuất bản')->dateTime()->sortable(),
        TextColumn::make('updated_at')->dateTime()->sortable(),
    ])
    ->filters([
        TernaryFilter::make('root_only')->label('Trang gốc')->queries(
            true: fn(Builder $query)=>$query->whereNull('p.parent_id'),
            false: fn(Builder $query)=>$query->whereNotNull('p.parent_id'),
            blank: fn(Builder $query)=>$query,
        ),
    ])
    ->recordActions([EditAction::make()]);
 }
}
