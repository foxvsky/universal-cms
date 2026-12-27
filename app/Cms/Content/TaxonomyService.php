<?php
namespace App\Cms\Content;
use App\Models\Term;
use App\Cms\Routing\UrlRegistry;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
final class TaxonomyService {
 public function create(array $data):Term {
    $data=$this->validate($data);
    return DB::transaction(function() use($data):Term {
        if(in_array($data['taxonomy'],['tag','post_tag','product_tag'],true))$data['noindex']=$data['noindex']??true;
        $term=Term::create($data);
        if(\Illuminate\Support\Facades\Schema::hasColumn('url_registry','target_kind') && ($kind=$this->routeKind($term->taxonomy)))app(UrlRegistry::class)->reserveTarget($kind,(int)$term->id,'vi',app(UrlRegistry::class)->termPath($term,'vi'));
        return $term;
    },3);
 }
 public function update(Term $term,array $data):Term {
    $data=$this->validate($data,$term);
    return DB::transaction(function() use($term,$data):Term {
        $term=Term::query()->lockForUpdate()->findOrFail($term->id);
        $oldKind=$this->routeKind($term->taxonomy);$newKind=$this->routeKind($data['taxonomy']);
        if($oldKind && $oldKind!==$newKind && \Illuminate\Support\Facades\Schema::hasColumn('url_registry','target_kind') && app(UrlRegistry::class)->pathForTarget($oldKind,(int)$term->id,'vi')){
            throw ValidationException::withMessages(['taxonomy'=>'Không đổi loại taxonomy sau khi đã có URL public.']);
        }
        $term->fill($data);$term->save();
        if($newKind && \Illuminate\Support\Facades\Schema::hasColumn('url_registry','target_kind')){
            $path=app(UrlRegistry::class)->termPath($term,'vi');
            if(app(UrlRegistry::class)->pathForTarget($newKind,(int)$term->id,'vi'))app(UrlRegistry::class)->hierarchyChanged($newKind,(int)$term->id,'vi',$path);
            else app(UrlRegistry::class)->reserveTarget($newKind,(int)$term->id,'vi',$path);
        }
        return $term;
    },3);
 }

 private function routeKind(string $taxonomy):?string {return match($taxonomy){'post_category'=>'post_category','product_category'=>'product_category','post_tag','product_tag','tag'=>'tag',default=>null};}
 public function validate(array $data,?Term $record=null):array {
    $data=validator($data,[
        'taxonomy'=>['required','string','max:64','in:product_category,post_category,tag,post_tag,product_tag,brand'],
        'name'=>['required','string','max:120'],
        'slug'=>['required','string','max:120','regex:/^[a-z0-9-]+$/'],
        'parent_id'=>['nullable','integer','exists:terms,id'],
        'description'=>['nullable','string','max:4000'],
        'image_media_id'=>['nullable','integer','exists:media,id'],
        'seo_title'=>['nullable','string','max:250'],
        'seo_description'=>['nullable','string','max:1000'],
        'noindex'=>['nullable','boolean'],
    ])->validate();
    if(!empty($data['image_media_id']) && \App\Models\Media::query()->whereKey($data['image_media_id'])->where('is_private',false)->doesntExist())
        throw ValidationException::withMessages(['image_media_id'=>'Chỉ được chọn media công khai cho ảnh taxonomy.']);
    $seen=$record?[$record->id]:[];$parent=$data['parent_id']??null;
    while($parent){
        if(in_array((int)$parent,$seen,true)||count($seen)>20)throw ValidationException::withMessages(['parent_id'=>'Danh mục bị vòng lặp hoặc quá sâu.']);
        $seen[]=(int)$parent;$term=Term::findOrFail($parent);
        if($term->taxonomy!==$data['taxonomy'])throw ValidationException::withMessages(['parent_id'=>'Danh mục cha phải cùng taxonomy.']);
        $parent=$term->parent_id;
    }
    if($record && $record->taxonomy!==$data['taxonomy']&&Term::where('parent_id',$record->id)->exists())throw ValidationException::withMessages(['taxonomy'=>'Không thay taxonomy khi còn danh mục con.']);
    return $data;
 }
}
