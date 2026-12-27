<?php
namespace App\Filament\Resources;
use App\Models\CmsLead;
use App\Filament\Resources\CmsLeadResource\Pages;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{Select,Textarea};
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
class CmsLeadResource extends Resource {
 protected static \BackedEnum | string | null $navigationIcon='heroicon-o-chart-bar';
 protected static \UnitEnum | string | null $navigationGroup='Marketing';
 protected static ?string $model=CmsLead::class;
 protected static ?string $modelLabel='Lead';
 protected static ?string $pluralModelLabel='Khách hàng tiềm năng';
 public static function form(Schema $schema):Schema{return $schema->components([
    Textarea::make('details')->label('Thông tin đã đồng ý cung cấp')->disabled()->dehydrated(false)->rows(10),
    Select::make('status')->options(['new'=>'Mới','contacted'=>'Đã liên hệ','closed'=>'Đã xử lý'])->required(),
 ]);}
 public static function table(Table $table):Table{return $table->columns([TextColumn::make('id')->label('Mã lead'),TextColumn::make('form_id')->label('Mã biểu mẫu'),TextColumn::make('status')->label('Trạng thái')->badge()->formatStateUsing(fn(string $state)=>match($state){'new'=>'Mới','contacted'=>'Đã liên hệ','closed'=>'Đã xử lý',default=>$state}),TextColumn::make('expires_at')->label('Hết hạn lúc')->dateTime(),TextColumn::make('created_at')->label('Tiếp nhận lúc')->dateTime()])->recordActions([EditAction::make()]);}
 public static function getPages():array{return ['index'=>Pages\ListRecords::route('/'),'edit'=>Pages\EditRecord::route('/{record}/edit')];}
}
