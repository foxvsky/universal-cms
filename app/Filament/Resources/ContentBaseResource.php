<?php
namespace App\Filament\Resources;
use App\Models\{Content,Media,Term};
use Filament\Resources\Resource;
use App\Filament\Support\Fields;
use Filament\Schemas\Schema;
use Filament\Forms\Components\{TextInput,Textarea,Select,RichEditor,Toggle,Hidden};
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Section;
use Filament\Forms\Components\Placeholder;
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
            Select::make('locale')->label('Ngôn ngữ')->options(['vi'=>'Tiếng Việt','en'=>'English'])->default('vi')->required(),
            Select::make('translation_group')->label('Nhóm bản dịch (chọn nội dung gốc)')->options(fn()=>Content::whereNotNull('translation_group')->when(static::contentType()!=='custom',fn($q)=>$q->where('type',static::contentType()))->pluck('title','translation_group'))->searchable(),
            TextInput::make('title')->label('Tiêu đề')->required()->maxLength(250),
            TextInput::make('slug')->label('Đường dẫn (để trống tự tạo)')->maxLength(180),
            Textarea::make('excerpt')->label('Mô tả ngắn')->maxLength(1000),
            Select::make('parent_id')->label('Trang cha')->options(fn(?Content $record)=>Content::where('type','page')->when($record,fn($q)=>$q->whereKeyNot($record->id))->orderBy('title')->pluck('title','id'))->searchable()->nullable()->visible(static::contentType()==='page'),
            Select::make('term_id')->label('Danh mục / Tag')->options(fn()=>Term::orderBy('name')->pluck('name','id'))->searchable(),
            Section::make('Thông tin sản phẩm')->description('Mã định danh và giá hiển thị công khai.')->columns(2)->schema([
                TextInput::make('sku')->label('SKU')->maxLength(100),
                Select::make('currency')->label('Tiền tệ')->options(['VND'=>'VND','USD'=>'USD'])->default('VND')->required(),
                TextInput::make('price')->label('Giá thường')->numeric()->minValue(0)->helperText('Để trống nếu sản phẩm chỉ báo giá.'),
                TextInput::make('sale_price')->label('Giá khuyến mãi')->numeric()->minValue(0)->helperText('Chỉ hiển thị khi thấp hơn giá thường.'),
            ])->visible(static::contentType()==='product'),
            Section::make('Phân loại và điều hướng')->columns(2)->schema([
                Select::make('term_ids')->label('Danh mục / tags bổ sung')->multiple()->options(fn()=>Term::pluck('name','id'))->searchable(),
                Toggle::make('featured')->label('Nổi bật')->default(false),
                Select::make('related_ids')->label('Nội dung liên quan')->multiple()->searchable()->options(fn()=>Content::orderBy('title')->limit(500)->pluck('title','id'))->columnSpanFull(),
            ]),
        ]),
        Tabs\Tab::make('Nội dung')->schema([
            RichEditor::make('body')->label('Nội dung')->toolbarButtons(['bold','italic','underline','strike','h2','h3','h4','blockquote','bulletList','orderedList','link','alignStart','alignCenter','alignEnd','insertCmsMedia','editCmsImage','undo','redo'])->plugins([new \App\Filament\Forms\ContentMediaPlugin])->resizableImages()->live(debounce: 600)->columnSpanFull(),
            Section::make('Mục lục tự động')->description('Tạo mục lục phân cấp từ tiêu đề H2, H3 và H4. Tiêu đề cần bật đúng cấp bằng thanh công cụ.')->schema([
                Toggle::make('toc_enabled')->label('Hiển thị mục lục trên trang công khai')->default(true)->live(),
                Placeholder::make('toc_preview')->label('Xem trước mục lục trực tiếp')->content(function (\Filament\Schemas\Components\Utilities\Get $get): \Illuminate\Support\HtmlString {
                    $built = app(\App\Cms\Content\TableOfContents::class)->build((string) ($get('body') ?? ''));
                    return new \Illuminate\Support\HtmlString(view('filament.content.toc-preview', ['items' => app(\App\Cms\Content\TableOfContents::class)->nest($built['items'])])->render());
                })->visible(fn (\Filament\Schemas\Components\Utilities\Get $get): bool => (bool) $get('toc_enabled'))->columnSpanFull(),
            ])->columnSpanFull(),
        ]),
        Tabs\Tab::make('Trường tùy chỉnh')->schema(fn(\Filament\Schemas\Components\Utilities\Get $get,?Content $record)=>Fields::dynamic(static::contentType()==='custom'?(string)($record?->type??$get('type')??''):static::contentType())),
        Tabs\Tab::make('Trình dựng trang')->schema([Fields::builder()]),
        Tabs\Tab::make('Thư viện')->schema([
            Fields::media('featured_media_id','Ảnh đại diện'),
            Fields::media('hero_media_id','Hero desktop')->visible(static::contentType()==='page'),
            Fields::media('hero_mobile_media_id','Hero mobile')->visible(static::contentType()==='page'),
            Fields::media('gallery','Album ảnh',true),
        ]),
        Tabs\Tab::make('Bố cục')->schema([Select::make('template_key')->options(fn()=>\App\Models\CmsTemplate::pluck('name','key'))->searchable(),Select::make('layout')->label('Layout')->options(config('cms.layouts'))->default('boxed')->required()]),
        Tabs\Tab::make('SEO & URL')->schema([
            TextInput::make('custom_path')->label('URL tùy chỉnh')->maxLength(240),
            TextInput::make('seo_title')->label('Tiêu đề SEO')->maxLength(250),
            Textarea::make('seo_description')->label('Mô tả SEO')->maxLength(1000),
            Toggle::make('noindex')->label('Ẩn khỏi công cụ tìm kiếm')->default(false),
            Placeholder::make('seo_preview')->label('Xem trước kết quả tìm kiếm')->content(fn(\Filament\Schemas\Components\Utilities\Get $get)=>new \Illuminate\Support\HtmlString(view('filament.content.seo-preview',['title'=>$get('seo_title')?:$get('title')?:'Tiêu đề trang','description'=>$get('seo_description')?:$get('excerpt')?:'Mô tả sẽ hiển thị cùng kết quả tìm kiếm.','path'=>$get('custom_path')?:'URL canonical tự tạo khi xuất bản'])->render()))->columnSpanFull(),
        ]),
    ])->columnSpanFull(),Hidden::make('lock_version')->default(0)]);
 }
 public static function table(Table $table):Table {
    return $table->columns([TextColumn::make('title')->label('Tiêu đề')->searchable(),TextColumn::make('slug')->label('Đường dẫn'),TextColumn::make('locale')->label('Ngôn ngữ'),TextColumn::make('workflow')->label('Trạng thái')->badge(),TextColumn::make('published_at')->label('Ngày xuất bản')->dateTime()->sortable(),TextColumn::make('updated_at')->label('Cập nhật')->dateTime()->sortable()])->recordActions([EditAction::make()]);
 }
}
