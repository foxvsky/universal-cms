<?php
namespace App\Cms\Content;
use App\Models\{PublishedContent,Term};
use Illuminate\Database\Eloquent\Builder;
final class QueryEngine {
 public function query(string $type,?int $term=null,string $order='latest',?string $locale=null,array $fields=[]): Builder {
    abort_unless(app(TypeRegistry::class)->exists($type),404);
    abort_unless(in_array($order,['latest','featured','name'],true) || ($type==='product' && $order==='price_asc'),422);
    abort_unless(in_array($locale??app()->getLocale(),['vi','en'],true),422);
    $q=PublishedContent::ofType($type)->where('locale',$locale??app()->getLocale());
    if ($term!==null) $q->where(fn($w)=>$w->where('term_id',$term)->orWhereExists(fn($sub)=>$sub->selectRaw('1')->from('published_term_links')->whereColumn('published_term_links.published_content_id','published_contents.id')->where('term_id',$term)));
    $fields=array_filter($fields,fn($value)=>$value!==null&&(!is_string($value)||trim($value)!==''));
    abort_if(count($fields)>10,422);
    foreach($fields as $key=>$value){
        if(!is_string($key)||!preg_match('/^[a-z][a-z0-9_]{0,63}$/D',$key))abort(422);
        $def=\App\Models\FieldDefinition::where('content_type',$type)->where('key',$key)->where('is_public',true)->where('is_filterable',true)->first();
        abort_unless($def,422);
        $q->whereExists(function($sub) use ($def,$key,$value){
            $sub->selectRaw('1')->from('published_field_values')
                ->whereColumn('published_field_values.published_content_id','published_contents.id')
                ->where('field_key',$key);
            $this->applyFieldFilter($sub,$def->field_type,$value);
        });
    }
    match($order){'name'=>$q->orderBy('title'),'price_asc'=>$q->orderBy('price'),'featured'=>$q->orderByDesc('featured')->orderByDesc('published_at'),default=>$q->orderByDesc('published_at')};
    return $q->orderByDesc('id');
 }

 /** Shared published query for term landing pages, including cross-type tags. */
 public function taxonomyQuery(Term $term,string $locale='vi'):Builder {
    $types=match($term->taxonomy){
        'post_category','post_tag'=>['post'],
        'product_category','product_tag'=>['product'],
        'tag'=>['post','product'],
        default=>[],
    };
    $types=array_values(array_filter($types,fn($type)=>app(TypeRegistry::class)->exists($type)));
    abort_if($types===[],404);
    return PublishedContent::query()->whereIn('type',$types)->where('locale',$locale)
        ->where(fn($query)=>$query->where('term_id',$term->id)->orWhereExists(fn($sub)=>$sub->selectRaw('1')->from('published_term_links')->whereColumn('published_term_links.published_content_id','published_contents.id')->where('term_id',$term->id)))
        ->orderByDesc('published_at')->orderByDesc('id');
 }

 private function applyFieldFilter($sub,string $fieldType,mixed $value): void {
    if ($fieldType === 'number') {
        if (is_array($value)) {
            $allowed = ['min','max'];
            $keys = array_keys($value);
            if ($keys === [] || array_diff($keys,$allowed) !== []) abort(422);
            if (array_key_exists('min',$value)) {
                if (!is_numeric($value['min'])) abort(422);
                $sub->where('value_number','>=',(float)$value['min']);
            }
            if (array_key_exists('max',$value)) {
                if (!is_numeric($value['max'])) abort(422);
                $sub->where('value_number','<=',(float)$value['max']);
            }
            return;
        }
        if (!is_numeric($value)) abort(422);
        $sub->where('value_number','=',(float)$value);
        return;
    }

    // Non-numeric fields: exact text match only; operators/arrays rejected.
    if (!is_scalar($value) || strlen((string)$value) > 191) abort(422);
    $sub->where('value_text',(string)$value);
 }
 public function related(PublishedContent $record) {
    $ids=array_slice(array_values(array_unique(array_filter($record->snapshot['related_ids']??[],fn($id)=>(int)$id!==$record->content_id))),0,24);
    $items=PublishedContent::whereIn('content_id',$ids)->whereIn('type',array_keys(app(TypeRegistry::class)->options()))->get()->keyBy('content_id');
    return collect($ids)->map(fn($id)=>$items->get($id))->filter()->values();
 }
 public function listing(string $type,int $limit=8,?int $term=null,string $order='latest') {
    return $this->query($type,$term,$order)->limit(max(1,min($limit,24)))->get();
 }
}
