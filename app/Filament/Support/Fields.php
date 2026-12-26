<?php
namespace App\Filament\Support;
use App\Models\{Media,FieldDefinition,Term};
use App\Cms\Content\TypeRegistry;
use Filament\Forms\Components\{Select,TextInput,Textarea,Toggle,DatePicker,RichEditor,Builder,FileUpload};
use Filament\Forms\Components\Builder\Block;
final class Fields {
 /** Picker option label with a small thumbnail; all dynamic text is escaped. */
 public static function pickerLabel(Media $m):\Illuminate\Support\HtmlString {
    $thumb=app(\App\Cms\Media\MediaUrl::class)->url($m->id,'admin-thumb');
    $img=$thumb?'<img src="'.e($thumb).'" alt="" style="width:28px;height:28px;object-fit:cover;border-radius:4px;vertical-align:middle;margin-right:6px">':'';
    $text=$m->name.($m->folder?' — '.$m->folder->name:'');
    return new \Illuminate\Support\HtmlString($img.e($text));
 }
 public static function media(string $name,string $label,bool $multiple=false):Select {
    $labelFor=fn($m)=>$m?self::pickerLabel($m):'';
    $select=Select::make($name)->label($label)->searchable()->allowHtml()
        ->getSearchResultsUsing(function(string $search)use($labelFor){
            $user=auth()->user();if(!$user||!$user->allows('media.read'))return [];
            $folderId=request()->integer('media_folder_id')?:null;
            return app(\App\Cms\Media\MediaManager::class)->searchForPicker($user,$search,$folderId)
                ->mapWithKeys(fn($m)=>[$m->id=>$labelFor($m)])->all();
        })
        ->getOptionLabelUsing(function($value)use($labelFor){
            $user=auth()->user();if(!$user)return '';
            $m=Media::with('folder')->find($value);return ($m&&(!$m->is_private||(int)$m->owner_id===(int)$user->id||$user->role==='super_admin'))?$labelFor($m):'';
        });
    if($multiple)$select->multiple();
    if(auth()->user()?->allows('media.write'))$select->createOptionForm([
        TextInput::make('alt')->label('Alt text')->maxLength(250),TextInput::make('caption')->label('Chú thích')->maxLength(500),
        Select::make('folder_id')->label('Thư mục')->options(fn()=>\App\Models\MediaFolder::orderBy('name')->pluck('name','id')->toArray())->searchable(),
        FileUpload::make('upload')->label('Upload ảnh')->storeFileNamesIn('original_names')->disk('local')->directory(fn()=> 'staged/'.auth()->id())->visibility('private')->acceptedFileTypes(['image/jpeg','image/png','image/webp'])->maxSize(20480)->multiple()->maxFiles(10)->required(),
    ])->createOptionUsing(function(array $data)use($multiple){
        $uploads=is_array($data['upload']??null)?$data['upload']:array_filter([(string)($data['upload']??'')]);
        $out=app(\App\Cms\Media\MediaManager::class)->ingestMany(auth()->user(),$uploads,isset($data['folder_id'])&&$data['folder_id']!==''?(int)$data['folder_id']:null,false,$data['alt']??null,is_array($data['original_names']??null)?$data['original_names']:[]);
        return $multiple?($out['created']?:null):($out['created'][0]??null);
    });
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
