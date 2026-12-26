<?php
namespace App\Filament\Resources;
use App\Models\NotFoundEntry;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Resources\NotFoundResource\Pages;
class NotFoundResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-exclamation-triangle';
 protected static \UnitEnum | string | null $navigationGroup='Hệ thống';
 protected static ?string $model=NotFoundEntry::class;
 protected static ?string $modelLabel='URL 404';
 protected static ?string $pluralModelLabel='URL 404';
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('path')->searchable(),TextColumn::make('hits')->sortable(),TextColumn::make('last_seen_at')->dateTime()->sortable()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/')];}
}
