<?php
namespace App\Http\Controllers;
use App\Models\{UrlRoute,PublishedContent};
use App\Cms\Routing\UrlRegistry;
use App\Cms\Content\QueryEngine;
use App\Cms\Rendering\ShortcodeRenderer;
use App\Cms\Core\Settings;
class SiteController {
 public function home(){
    if(UrlRoute::where('path','/')->exists())return $this->show('');
    return view('cms.home',['products'=>app(QueryEngine::class)->listing('product',8),'posts'=>app(QueryEngine::class)->listing('post',4),'seo'=>app(\App\Cms\Content\SeoResolver::class)->home()]);
 }
 public function show(string $path=''){
    $normalized='/'.trim($path,'/');
    $route=UrlRoute::where('path',$normalized)->first();
    if(!$route){if(strlen($normalized)<=120 && !preg_match('~[a-z0-9_-]{40,}~',$normalized) && preg_match('~^/[a-z0-9_-]+(?:/[a-z0-9_-]+)*$~D',$normalized)){try{\Illuminate\Support\Facades\DB::table('cms_404_logs')->upsert([['path'=>$normalized,'hits'=>0,'last_seen_at'=>now()]],['path'],['last_seen_at']);\Illuminate\Support\Facades\DB::table('cms_404_logs')->where('path',$normalized)->increment('hits');}catch(\Throwable){}}abort(404);}
    $kind = $route->target_kind ?? 'content';
    if($kind==='content' && (!$route->content_id || !PublishedContent::query()->where('content_id',$route->content_id)->exists()))abort(404);
    if(in_array($kind,['post_category','product_category','tag'],true) && !\App\Models\Term::query()->whereKey($route->target_id)->exists())abort(404);
    if ($route->redirect_path) {
        $query=request()->getQueryString();
        return redirect($route->redirect_path.($query?'?'.$query:''), (int) $route->status_code);
    }
    if ($kind === 'post_archive' || $kind === 'product_archive') {
        app()->setLocale((string)($route->locale??'vi'));
        $canonical = app(UrlRegistry::class)->archivePath(substr($kind, 0, -8), $route->locale ?? 'vi');
        abort_unless($canonical, 404);
        if ($normalized !== $canonical) return redirect($canonical, 301);
        return $this->catalog(substr($kind, 0, -8));
    }
    if (in_array($kind, ['post_category','product_category','tag'], true)) return $this->termLanding($route, $normalized);
    abort_unless($kind === 'content' && $route->content_id, 404);
    $record=PublishedContent::where('content_id',$route->content_id)->firstOrFail();
    $canonical=app(UrlRegistry::class)->pathFor($route->content_id);abort_unless($canonical,404);
    if($normalized!==$canonical)return redirect($canonical,301);
    abort_unless(app(\App\Cms\Content\TypeRegistry::class)->exists($record->type),404);
    app()->setLocale($record->locale);
    $snapshot=$record->snapshot;
    // Revoked field visibility must take effect without exposing an old public snapshot.
    $snapshot['custom_fields']=app(\App\Cms\Content\FieldEngine::class)->publicValues($record->type,$snapshot['custom_fields']??[]);
    $blocks=app(\App\Cms\Rendering\BlockEngine::class)->render($snapshot['template_blocks']??[],$snapshot).app(\App\Cms\Rendering\BlockEngine::class)->render($snapshot['blocks']??[],$snapshot);
    $body = app(ShortcodeRenderer::class)->render(app(\App\Cms\Content\ContentBodyRenderer::class)->render($snapshot['body']??'')).$blocks;
    $toc = ['html' => $body, 'items' => []];
    if (($snapshot['toc_enabled'] ?? true) && preg_match('/<h[2-4](?:\s|>)/i', $body)) {
        $toc = app(\App\Cms\Content\TableOfContents::class)->build($body);
        $body = $toc['html'];
    }
    return view('cms.detail',['record'=>$record,'s'=>$snapshot,'body'=>$body,'toc'=>app(\App\Cms\Content\TableOfContents::class)->nest($toc['items'] ?? []),'canonical'=>$canonical,'seo'=>app(\App\Cms\Content\SeoResolver::class)->content($record,$canonical)]);
 }
 public function catalog(string $type){
    if (!in_array($type, ['post','product'], true)) abort(404);
    $archive = app(UrlRegistry::class)->archivePath($type, app()->getLocale());
    if (request()->route()?->getName() === 'cms.catalog' && $archive) {
        $query=request()->getQueryString();
        return redirect($archive.($query?'?'.$query:''),301);
    }
    $data=request()->validate(['term'=>'nullable|integer','order'=>'nullable|in:latest,featured,name,price_asc','locale'=>'nullable|in:vi,en','fields'=>'nullable|array|max:10','fields.*'=>'nullable|string|max:191']);
    abort_if(($data['order']??'latest')==='price_asc' && $type!=='product',422);
    $data['fields']=array_filter($data['fields']??[],fn($value)=>$value!==null&&(!is_string($value)||trim($value)!==''));
    app()->setLocale($data['locale']??app()->getLocale());
    $query=app(QueryEngine::class)->query($type,$data['term']??null,$data['order']??'latest',app()->getLocale(),$data['fields']??[]);
    $mixedCurrencies=false;
    if($type==='product'){
        $currencies=(clone $query)->select('snapshot')->get()->map(fn($row)=>(string)($row->snapshot['currency']??'VND'))->unique()->take(2);
        $mixedCurrencies=$currencies->count()>1;
        if($mixedCurrencies && ($data['order']??'')==='price_asc'){
            return redirect()->to(request()->url().'?'.http_build_query(array_filter($data,fn($key)=>$key!=='order',ARRAY_FILTER_USE_KEY)))->with('catalog_notice','Không thể sắp xếp chung theo giá khi sản phẩm dùng nhiều loại tiền tệ.');
        }
    }
    $records=$query->paginate(24)->withQueryString();
    $path=app(UrlRegistry::class)->archivePath($type,app()->getLocale())??request()->path();
    $filtered=request()->except(['page','locale']);
    $filtered=array_filter($filtered,function($value){
        if(is_array($value))return array_filter($value,fn($child)=>$child!==null&&(!is_string($child)||trim($child)!==''))!==[];
        if($value===null||$value==='')return false;
        return !($value==='latest');
    });
    $hasResults=$records->count()>0 && $records->currentPage()<=$records->lastPage();
    $indexable=$filtered===[] && $hasResults;
    $canonical=$indexable?$path.(request()->filled('page')?'?page='.$records->currentPage():''):$path;
    $archiveTitle=app(\App\Cms\Content\TypeRegistry::class)->options()[$type]??$type;
    $seo=app(\App\Cms\Content\SeoResolver::class)->page('website',$archiveTitle,'Danh sách '.$archiveTitle.' đã xuất bản.',$canonical,['indexable'=>$indexable,'schema'=>['@type'=>'CollectionPage','name'=>$archiveTitle,'url'=>rtrim((string)config('app.url'),'/').$path]]);
    $seo=app(\App\Cms\Content\SeoResolver::class)->itemList($seo,$records->items(),'CollectionPage');
    return response()->view('cms.catalog',compact('records','type','mixedCurrencies','seo'))
        ->header('X-Robots-Tag',$indexable?'index, follow':'noindex, follow');
 }

 public function termLanding(UrlRoute $route, string $normalized){
    app()->setLocale((string)($route->locale??'vi'));
    $term=\App\Models\Term::query()->whereKey($route->target_id)->firstOrFail();
    $canonical=app(UrlRegistry::class)->pathForTarget((string)$route->target_kind,(int)$term->id,(string)($route->locale??'vi'));
    abort_unless($canonical,404);
    if($normalized!==$canonical)return redirect($canonical,301);
    $type=match($route->target_kind){'post_category'=>'post','product_category'=>'product',default=>'tag'};
    $records=app(QueryEngine::class)->taxonomyQuery($term,(string)($route->locale??'vi'))->paginate(24)->withQueryString();
    $parent=$term->parent;
    $children=$term->children()->orderBy('name')->get();
    $isTag=$route->target_kind==='tag';
    $noindex=(bool)$term->noindex || ($isTag && \App\Cms\Core\Settings::get('seo.index_tags','0')!=='1');
    $termFilters=request()->except(['page','locale']);
    $termFilters=array_filter($termFilters,function($value){if(is_array($value))return array_filter($value,fn($v)=>$v!==null&&(!is_string($v)||trim($v)!==''))!==[];return $value!==null&&$value!=='';});
    $hasResults=$records->count()>0 && $records->currentPage()<=$records->lastPage();
    $termIndexable=$noindex===false && $termFilters===[] && $hasResults;
    $seo=app(\App\Cms\Content\SeoResolver::class)->term($term,$canonical,$termIndexable);
    $seo['canonical']=rtrim((string)config('app.url'),'/').$canonical.($termIndexable&&request()->filled('page')?'?page='.max(1,(int)request('page')):'');
    $seo=app(\App\Cms\Content\SeoResolver::class)->itemList($seo,$records->items(),'CollectionPage');
    return response()->view('cms.term',compact('term','records','canonical','parent','children','noindex','type','seo'))
        ->header('X-Robots-Tag',$termIndexable?'index, follow':'noindex, follow');
 }
 public function search(){
    $input=request()->validate(['q'=>'nullable|string|max:100']);$q=trim($input['q']??'');$records=PublishedContent::whereIn('type',array_keys(app(\App\Cms\Content\TypeRegistry::class)->options()))->when($q!=='',fn($query)=>$query->where('title','like','%'.str_replace(['%','_'],'',$q).'%'))->latest('published_at')->paginate(24)->withQueryString();
    $searchDescription=trim((string)Settings::get('site.description',''))?:'Tìm kiếm sản phẩm và bài viết đã xuất bản.';
    $seo=app(\App\Cms\Content\SeoResolver::class)->page('website',$q!==''?'Tìm kiếm: '.$q:'Tìm kiếm',$searchDescription,'/search',['indexable'=>false]);
    return view('cms.search',compact('records','q','seo'));
 }
 public function sitemap(){
    $urls=app(UrlRegistry::class);
    $entries=collect(['/'])->merge(PublishedContent::whereIn('type',array_keys(app(\App\Cms\Content\TypeRegistry::class)->options()))->orderBy('id')->limit(50000)->get()->filter(fn($r)=>!($r->snapshot['noindex']??false))->map(fn($r)=>$urls->pathFor($r->content_id))->filter()->values());
    foreach(['post','product'] as $type)foreach(['vi','en'] as $locale)if($path=$urls->archivePath($type,$locale))$entries->push($path);
    foreach(\App\Models\Term::query()->where('noindex',false)->whereExists(function($query){$query->selectRaw('1')->from('published_term_links')->join('published_contents','published_contents.id','=','published_term_links.published_content_id')->whereColumn('published_term_links.term_id','terms.id');})->get() as $term){
        $kind=match($term->taxonomy){'post_category'=>'post_category','product_category'=>'product_category','post_tag','product_tag','tag'=>'tag',default=>null};
        if(!$kind || ($kind==='tag' && \App\Cms\Core\Settings::get('seo.index_tags','0')!=='1'))continue;
        foreach(['vi','en'] as $locale)if($path=$urls->pathForTarget($kind,(int)$term->id,$locale))$entries->push($path);
    }
    $entries=$entries->unique()->values();
    return response()->view('cms.sitemap',compact('entries'))->header('Content-Type','application/xml; charset=UTF-8');
 }
 public function robots(){return response("User-agent: *\nDisallow: /admin\nSitemap: ".rtrim(config('app.url'),'/')."/sitemap.xml\n",200,['Content-Type'=>'text/plain']);}
}
