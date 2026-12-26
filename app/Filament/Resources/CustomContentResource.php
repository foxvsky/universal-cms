<?php
namespace App\Filament\Resources;
use App\Filament\Resources\CustomContentResource\Pages;
class CustomContentResource extends ContentBaseResource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-squares-2x2';
 protected static \UnitEnum | string | null $navigationGroup='Nội dung';
 protected static ?string $slug='custom-contents';
 protected static ?string $modelLabel='Nội dung tùy chỉnh';
 protected static ?string $pluralModelLabel='Nội dung tùy chỉnh';
 public static function contentType():string{return 'custom';}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
