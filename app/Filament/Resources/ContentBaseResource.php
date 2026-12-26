<?php
namespace App\Filament\Resources;
use App\Models\{Content,Media,Term};
use Filament\Resources\Resource;
use App\Filament\Support\Fields;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,RichEditor,Toggle,Hidden};
use Filament\Schemas\Components\Tabs;
use Filament\Tables\Table;
use Filament\Tables\Columns\TextColumn;
use Filament\Actions\EditAction;
use Illuminate\Database\Eloquent\Builder;
abstract class ContentBaseResource extends Resource {
 protected static ?string $model=Content::class;
 public static function contentType():string {return 'page';}
 public static function getEloquentQuery():Builder {return static::contentType()==='custom'?parent::getEloquentQuery()->whereNotIn('contents.type',['product','post','page']):parent::getEloquentQuery()->where('contents.type',static::contentType());}
 public static function form(Schema $schema):Schema {
    return $schema->components([Tabs::make('Nội dung')->tabs([
        Tabs\Tab::make('Thông tin')->schema([
            Select::make('type')->label('Loại nội dung')->options(fn()=>\App\Models\ContentType::where('enabled',true)->pluck('name','key'))->visible(static::contentType()==='custom')->required(static::contentType()==='custom')->live()->disabled(fn(string $operation)=>$operation==='edit'),
            Select::make('locale')->options(['vi'=>'Tiếng Việt','en'=>'English'])->default('vi')->required(),
            Select::make('translation_group')->label('Nhóm bản dịch (chọn nội dung gốc)')->options(fn()=>Content::whereNotNull('translation_group')->when(static::contentType()!=='custom',fn($q)=>$q->where('type',static::contentType()))->pluck('title','translation_group'))->searchable(),
            TextInput::make('title')->label('Tiêu đề')->required()->maxLength(250),
            TextInput::make('slug')->label('Slug (để trống tự tạo)')->maxLength(180),
            Textarea::make('excerpt')->label('Mô tả ngắn')->maxLength(1000),
            Select::make('parent_id')->label('Trang cha')->options(fn(?Content $record)=>Content::where('type','page')->when($record,fn($q)=>$q->whereKeyNot($record->id))->orderBy('title')->pluck('title','id'))->searchable()->nullable()->visible(static::contentType()==='page'),
            Select::make('term_id')->label('Danh mục / Tag')->options(fn()=>Term::orderBy('name')->pluck('name','id'))->searchable(),
            TextInput::make('sku')->label('SKU')->maxLength(100)->visible(static::contentType()==='product'),
            TextInput::make('price')->label('Giá')->numeric()->minValue(0)->visible(static::contentType()==='product'),
            TextInput::make('sale_price')->label('Giá khuyến mãi')->numeric()->minValue(0)->visible(static::contentType()==='product'),
            Select::make('currency')->label('Tiền tệ')->options(['VND'=>'VND','USD'=>'USD'])->default('VND')->visible(static::contentType()==='product'),
            Select::make('term_ids')->label('Danh mục / tags bổ sung')->multiple()->options(fn()=>Term::pluck('name','id'))->searchable(),
            Toggle::make('featured')->label('Nổi bật')->default(false),
            Select::make('related_ids')->label('Nội dung liên quan')->multiple()->searchable()->options(fn()=>Content::orderBy('title')->limit(500)->pluck('title','id')),
        ]),
        Tabs\Tab::make('Nội dung')->schema([
            RichEditor::make('body')->label('Nội dung (shortcode trong đoạn riêng)')->toolbarButtons(['bold','italic','underline','strike','h2','h3','blockquote','bulletList','orderedList','link','undo','redo'])->columnSpanFull(),
        ]),
        Tabs\Tab::make('Trường tùy chỉnh')->schema(fn(\Filament\Schemas\Components\Utilities\Get $get,?Content $record)=>Fields::dynamic(static::contentType()==='custom'?(string)($record?->type??$get('type')??''):static::contentType())),
        Tabs\Tab::make('Page Builder')->schema([Fields::builder()]),
        Tabs\Tab::make('Media')->schema([
            Fields::media('featured_media_id','Ảnh đại diện'),
            Fields::media('hero_media_id','Hero desktop')->visible(static::contentType()==='page'),
            Fields::media('hero_mobile_media_id','Hero mobile')->visible(static::contentType()==='page'),
            Fields::media('gallery','Album ảnh',true),
        ]),
        Tabs\Tab::make('Bố cục')->schema([Select::make('template_key')->options(fn()=>\App\Models\CmsTemplate::pluck('name','key'))->searchable(),Select::make('layout')->label('Layout')->options(config('cms.layouts'))->default('boxed')->required()]),
        Tabs\Tab::make('SEO / URL')->schema([
            TextInput::make('custom_path')->label('URL tùy chỉnh')->maxLength(240),
            TextInput::make('seo_title')->label('Meta title')->maxLength(250),
            Textarea::make('seo_description')->label('Meta description')->maxLength(1000),
            Toggle::make('noindex')->label('Noindex')->default(false),
        ]),
    ])->columnSpanFull(),Hidden::make('lock_version')->default(0)]);
 }
 public static function table(Table $table):Table {
    return $table->columns([TextColumn::make('title')->label('Tiêu đề')->searchable(),TextColumn::make('slug'),TextColumn::make('locale'),TextColumn::make('workflow')->badge(),TextColumn::make('published_at')->label('Xuất bản')->dateTime()->sortable(),TextColumn::make('updated_at')->dateTime()->sortable()])->recordActions([EditAction::make()]);
 }
}
