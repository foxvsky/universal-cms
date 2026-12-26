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
    return view('cms.home',['products'=>app(QueryEngine::class)->listing('product',8),'posts'=>app(QueryEngine::class)->listing('post',4)]);
 }
 public function show(string $path=''){
    $normalized='/'.trim($path,'/');
    $route=UrlRoute::where('path',$normalized)->first();
    if(!$route){if(strlen($normalized)<=120 && !preg_match('~[a-z0-9_-]{40,}~',$normalized) && preg_match('~^/[a-z0-9_-]+(?:/[a-z0-9_-]+)*$~D',$normalized)){try{\Illuminate\Support\Facades\DB::table('cms_404_logs')->upsert([['path'=>$normalized,'hits'=>0,'last_seen_at'=>now()]],['path'],['last_seen_at']);\Illuminate\Support\Facades\DB::table('cms_404_logs')->where('path',$normalized)->increment('hits');}catch(\Throwable){}}abort(404);}
    $record=PublishedContent::where('content_id',$route->content_id)->firstOrFail();
    $canonical=app(UrlRegistry::class)->pathFor($route->content_id);abort_unless($canonical,404);
    if($normalized!==$canonical)return redirect($canonical,301);
    abort_unless(app(\App\Cms\Content\TypeRegistry::class)->exists($record->type),404);
    app()->setLocale($record->locale);
    $snapshot=$record->snapshot;
    // Revoked field visibility must take effect without exposing an old public snapshot.
    $snapshot['custom_fields']=app(\App\Cms\Content\FieldEngine::class)->publicValues($record->type,$snapshot['custom_fields']??[]);
    $blocks=app(\App\Cms\Rendering\BlockEngine::class)->render($snapshot['template_blocks']??[],$snapshot).app(\App\Cms\Rendering\BlockEngine::class)->render($snapshot['blocks']??[],$snapshot);
    $body = app(ShortcodeRenderer::class)->render($snapshot['body']??'').$blocks;
    $toc = ['html' => $body, 'items' => []];
    if ($record->type === 'post') {
        $toc = app(\App\Cms\Content\TableOfContents::class)->build($body);
        $body = $toc['html'];
    }
    return view('cms.detail',['record'=>$record,'s'=>$snapshot,'body'=>$body,'toc'=>$toc['items'] ?? [],'canonical'=>$canonical]);
 }
 public function catalog(string $type){
    $data=request()->validate(['term'=>'nullable|integer','order'=>'nullable|in:latest,featured,name,price_asc','locale'=>'nullable|in:vi,en','fields'=>'nullable|array|max:10','fields.*'=>'nullable|string|max:191']);
    app()->setLocale($data['locale']??'vi');
    $records=app(QueryEngine::class)->query($type,$data['term']??null,$data['order']??'latest',app()->getLocale(),$data['fields']??[])->paginate(24)->withQueryString();
    return view('cms.catalog',compact('records','type'));
 }
 public function search(){
    $input=request()->validate(['q'=>'nullable|string|max:100']);$q=trim($input['q']??'');$records=PublishedContent::whereIn('type',array_keys(app(\App\Cms\Content\TypeRegistry::class)->options()))->when($q!=='',fn($query)=>$query->where('title','like','%'.str_replace(['%','_'],'',$q).'%'))->latest('published_at')->paginate(24)->withQueryString();
    return view('cms.search',compact('records','q'));
 }
 public function sitemap(){
    $entries=PublishedContent::whereIn('type',array_keys(app(\App\Cms\Content\TypeRegistry::class)->options()))->orderBy('id')->limit(50000)->get()->filter(fn($r)=>!($r->snapshot['noindex']??false))->map(fn($r)=>app(UrlRegistry::class)->pathFor($r->content_id))->filter();
    return response()->view('cms.sitemap',compact('entries'))->header('Content-Type','application/xml; charset=UTF-8');
 }
 public function robots(){return response("User-agent: *\nDisallow: /admin\nSitemap: ".rtrim(config('app.url'),'/')."/sitemap.xml\n",200,['Content-Type'=>'text/plain']);}
}
