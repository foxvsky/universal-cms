<?php
namespace App\Filament\Resources;
use App\Models\AuditEntry;
use Filament\Resources\Resource;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use App\Filament\Resources\AuditResource\Pages;
class AuditResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-document-text';
 protected static \UnitEnum | string | null $navigationGroup='Hệ thống';
 protected static ?string $model=AuditEntry::class;
 protected static ?string $modelLabel='Nhật ký thao tác';
 protected static ?string $pluralModelLabel='Nhật ký thao tác';
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('action'),TextColumn::make('actor_id'),TextColumn::make('subject'),TextColumn::make('subject_id'),TextColumn::make('created_at')->dateTime()->sortable()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/')];}
}
