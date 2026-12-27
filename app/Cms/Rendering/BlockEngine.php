<?php
namespace App\Cms\Rendering;
use App\Cms\Content\TypeRegistry;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
final class BlockEngine {
 public function validate(array $blocks):array {
    Validator::make(['blocks'=>$blocks],['blocks'=>'array|max:40','blocks.*.type'=>['required',Rule::in(['text','heading','image','products','latest_posts','listing','slider','menu','form','binding','button'])],'blocks.*.data'=>'required|array'])->validate();
    $result=[];
    foreach($blocks as $block){
        $key=$block['type'];$data=$block['data'];
        $rules=match($key){
            'text'=>['html'=>'required|string|max:100000'],'heading'=>['text'=>'required|string|max:200'],
            'image'=>['id'=>['required','integer',Rule::exists('media','id')->where('is_private',0)],'preset'=>['nullable',Rule::in(array_merge(['original'],array_keys(config('cms.presets'))))]],
            'products','latest_posts','listing'=>['limit'=>'required|integer|min:1|max:24','source'=>['nullable',Rule::in(array_keys(app(TypeRegistry::class)->options()))],'term'=>'nullable|integer|exists:terms,id','order'=>['nullable',Rule::in(['latest','featured','name','price_asc'])]],
            'slider','menu','form'=>['name'=>'required|string|max:64|regex:/^[a-z0-9-]+$/'],
            'binding'=>['path'=>'required|string|max:100|regex:/^(content\.(title|excerpt|price)|fields\.[a-z][a-z0-9_]*|site\.(name|hotline|description))$/'],
            'button'=>['label'=>'required|string|max:100','path'=>'required|string|max:240|regex:~^/(?:[a-z0-9_-]+/)*[a-z0-9_-]*$~D'],
        };
        $data=Validator::make($data,$rules)->validate();
        if($key==='text')$data['html']=app(HtmlSanitizer::class)->clean($data['html']);
        $result[]=['type'=>$key,'data'=>$data];
    }
    return $result;
 }
 public function render(array $blocks,array $snapshot=[]):string {
    $out='';
    foreach(array_slice($blocks,0,40) as $block){
        $key=$block['type']??'';$d=$block['data']??[];
        if(!is_array($d))continue;
        $out.=match($key){
            'text'=>app(HtmlSanitizer::class)->clean($d['html']??''),
            'heading'=>'<h2>'.e($d['text']??'').'</h2>',
            'binding'=>'<p>'.e(app(BindingResolver::class)->resolve((string)($d['path']??''),$snapshot)).'</p>',
            'button'=>$this->button($d),
            default=>app(ComponentRegistry::class)->render($key,$d),
        };
    }
    return $out;
 }
 private function button(array $data):string{
    $path=app(\App\Cms\Appearance\MenuResolver::class)->path(['path'=>$data['path']??'']);
    if($path)return '<a class="button-link" href="'.e($path).'">'.e($data['label']??'').'</a>';
    return auth()->user()?->can('viewAny',\App\Models\Menu::class)?'<span class="cms-component-warning" role="status">Nút “'.e($data['label']??''). '” không trỏ tới nội dung hoặc form đang hoạt động.</span>':'';
 }
}
