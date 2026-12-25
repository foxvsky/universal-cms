<?php
namespace App\Filament\Support;
use App\Models\{Media,FieldDefinition,Term};
use App\Cms\Content\TypeRegistry;
use Filament\Forms\Components\{Select,TextInput,Textarea,Toggle,DatePicker,RichEditor,Builder,FileUpload};
use Filament\Forms\Components\Builder\Block;
final class Fields {
 public static function media(string $name,string $label):Select {
    $select=Select::make($name)->label($label)->searchable()
        ->getSearchResultsUsing(fn(string $search)=>Media::where('is_private',false)->where('name','like','%'.mb_substr($search,0,100).'%')->limit(50)->pluck('name','id')->all())
        ->getOptionLabelUsing(fn($value)=>Media::where('is_private',false)->find($value)?->name);
    if(auth()->user()?->allows('media.write'))$select->createOptionForm([
        TextInput::make('name')->required()->maxLength(200),TextInput::make('alt')->maxLength(250),
        FileUpload::make('upload')->disk('local')->directory(fn()=> 'staged/'.auth()->id())->visibility('private')->acceptedFileTypes(['image/jpeg','image/png','image/webp'])->maxSize(20480)->required(),
    ])->createOptionUsing(fn(array $data)=>app(\App\Cms\Media\MediaManager::class)->ingest(auth()->user(),$data['upload'],$data['name'],$data['alt']??null,false)->id);
    return $select;
 }
 public static function dynamic(string $type):array {
    return FieldDefinition::where('content_type',$type)->orderBy('sort')->limit(100)->get()->map(function($d){
        $name='custom_fields.'.$d->key;
        $field=match($d->field_type){
            'number'=>TextInput::make($name)->numeric(),'textarea'=>Textarea::make($name)->maxLength(2000),'boolean'=>Toggle::make($name),
            'select'=>Select::make($name)->options($d->choices??[]),'date'=>DatePicker::make($name),'media'=>self::media($name,$d->label),
            default=>TextInput::make($name)->maxLength(191),
        };return $field->label($d->label)->required($d->required);
    })->all();
 }
 public static function builder(string $name='blocks'):Builder {
    $listing=fn()=>[Select::make('source')->options(fn()=>app(TypeRegistry::class)->options())->default('product'),TextInput::make('limit')->integer()->minValue(1)->maxValue(24)->default(8)->required(),Select::make('term')->options(fn()=>Term::pluck('name','id'))->searchable(),Select::make('order')->options(['latest'=>'Mới nhất','featured'=>'Nổi bật','price_asc'=>'Giá tăng','name'=>'Tên'])->default('latest')];
    return Builder::make($name)->blocks([
        Block::make('heading')->label('Tiêu đề')->schema([TextInput::make('text')->required()->maxLength(200)]),
        Block::make('text')->label('Văn bản')->schema([RichEditor::make('html')->required()->toolbarButtons(['bold','italic','h2','h3','bulletList','orderedList','link'])]),
        Block::make('image')->label('Hình ảnh')->schema([self::media('id','Ảnh')->required(),Select::make('preset')->options(array_combine(array_keys(config('cms.presets')),array_keys(config('cms.presets'))))->default('banner-desktop')]),
        Block::make('listing')->label('Danh sách động')->schema($listing()),
        Block::make('slider')->label('Slider')->schema([Select::make('name')->options(fn()=>\App\Models\Slider::pluck('name','key'))->required()]),
        Block::make('menu')->label('Menu')->schema([Select::make('name')->options(fn()=>\App\Models\Menu::pluck('name','key'))->required()]),
        Block::make('form')->label('Form liên hệ')->schema([Select::make('name')->options(fn()=>\App\Models\CmsForm::pluck('name','key'))->required()]),
        Block::make('binding')->label('Dữ liệu động')->schema([TextInput::make('path')->placeholder('content.title hoặc fields.power')->required()]),
        Block::make('button')->label('Nút CTA')->schema([TextInput::make('label')->required()->maxLength(100),TextInput::make('path')->required()->maxLength(240)]),
    ])->maxItems(40)->reorderableWithButtons()->collapsible()->cloneable()->columnSpanFull();
 }
}
