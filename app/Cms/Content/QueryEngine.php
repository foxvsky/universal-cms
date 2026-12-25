<?php
namespace App\Cms\Content;
use App\Models\PublishedContent;
use Illuminate\Database\Eloquent\Builder;
final class QueryEngine {
 public function query(string $type,?int $term=null,string $order='latest',?string $locale=null,array $fields=[]): Builder {
    abort_unless(app(TypeRegistry::class)->exists($type),404);
    abort_unless(in_array($order,['latest','featured','name','price_asc'],true),422);
    abort_unless(in_array($locale??app()->getLocale(),['vi','en'],true),422);
    $q=PublishedContent::ofType($type)->where('locale',$locale??app()->getLocale());
    if ($term!==null) $q->where(fn($w)=>$w->where('term_id',$term)->orWhereExists(fn($sub)=>$sub->selectRaw('1')->from('published_term_links')->whereColumn('published_term_links.published_content_id','published_contents.id')->where('term_id',$term)));
    abort_if(count($fields)>10,422);
    foreach($fields as $key=>$value){
        if(!is_scalar($value)||strlen((string)$value)>191||!preg_match('/^[a-z][a-z0-9_]{0,63}$/D',(string)$key))abort(422);
        abort_unless(\App\Models\FieldDefinition::where('content_type',$type)->where('key',$key)->where('is_public',true)->exists(),422);
        $q->whereExists(fn($sub)=>$sub->selectRaw('1')->from('published_field_values')->whereColumn('published_field_values.published_content_id','published_contents.id')->where('field_key',$key)->where('value_text',(string)$value));
    }
    match($order){'name'=>$q->orderBy('title'),'price_asc'=>$q->orderBy('price'),'featured'=>$q->orderByDesc('featured')->orderByDesc('published_at'),default=>$q->orderByDesc('published_at')};
    return $q->orderByDesc('id');
 }
 public function related(PublishedContent $record) {
    $ids=array_slice(array_values(array_filter($record->snapshot['related_ids']??[],fn($id)=>(int)$id!==$record->content_id)),0,24);
    $items=PublishedContent::whereIn('content_id',$ids)->whereIn('type',array_keys(app(TypeRegistry::class)->options()))->get()->keyBy('content_id');
    return collect($ids)->map(fn($id)=>$items->get($id))->filter()->values();
 }
 public function listing(string $type,int $limit=8,?int $term=null,string $order='latest') {
    return $this->query($type,$term,$order)->limit(max(1,min($limit,24)))->get();
 }
}
