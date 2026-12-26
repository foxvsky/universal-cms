<?php
namespace App\Filament\Resources;
use App\Filament\Resources\PageResource\Pages;
class PageResource extends ContentBaseResource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-document';
 protected static \UnitEnum | string | null $navigationGroup='Nội dung';
 protected static ?string $slug='pages';
 protected static ?string $modelLabel='Trang';
 protected static ?string $pluralModelLabel='Trang';
 public static function contentType():string{return 'page';}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
