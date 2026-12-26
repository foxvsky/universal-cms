<?php
namespace App\Filament\Resources;
use App\Filament\Resources\PageResource\Pages;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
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
    return $table->columns([
        TextColumn::make('title')->label('Tiêu đề')->searchable(),
        TextColumn::make('slug'),
        TextColumn::make('locale'),
        TextColumn::make('homepage_locales')->label('Homepage')->state(fn($record)=>($v=DB::table('cms_homepages')->where('content_id',$record->id)->pluck('locale')->implode(', ')) !== '' ? $v : null)->badge()->color('success')->placeholder('-'),
        TextColumn::make('workflow')->badge(),
        TextColumn::make('published_at')->label('Xuất bản')->dateTime()->sortable(),
        TextColumn::make('updated_at')->dateTime()->sortable(),
    ])->recordActions([EditAction::make()]);
 }
}
