<?php
namespace App\Filament\Resources;
use App\Filament\Resources\PostResource\Pages;
class PostResource extends ContentBaseResource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-document-text';
 protected static \UnitEnum | string | null $navigationGroup='Nội dung';
 protected static ?string $slug='posts';
 protected static ?string $modelLabel='Bài viết';
 protected static ?string $pluralModelLabel='Bài viết';
 public static function contentType():string{return 'post';}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
