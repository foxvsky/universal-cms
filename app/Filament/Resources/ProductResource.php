<?php
namespace App\Filament\Resources;
use App\Filament\Resources\ProductResource\Pages;
class ProductResource extends ContentBaseResource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-shopping-cart';
 protected static \UnitEnum | string | null $navigationGroup='Nội dung';
 protected static ?string $slug='products';
 protected static ?string $modelLabel='Sản phẩm';
 protected static ?string $pluralModelLabel='Sản phẩm';
 public static function contentType():string{return 'product';}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'create'=>Pages\CreateRecord::route('/create'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
