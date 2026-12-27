<?php
namespace App\Cms\Appearance;
use App\Models\{CmsForm,Menu,MenuAssignment,PublishedContent,UrlRoute};
final class MenuResolver {
 public function activeMenu(string $location='primary',?string $locale=null):?Menu{
    $locale??=app()->getLocale();
    $assigned=MenuAssignment::query()->where('location',$location)->where('locale',$locale)->with('menu')->first()?->menu;
    if($assigned)return $assigned;
    $key=$location==='footer'?'primary':$location;
    return Menu::query()->where('key',$key)->where('locale',$locale)->first()??Menu::query()->where('key',$key)->first();
 }
 public function path(array $item):?string{
    if(!empty($item['content_id'])){
        $record=PublishedContent::where('content_id',$item['content_id'])->first();
        return $record&&app(\App\Cms\Content\TypeRegistry::class)->exists($record->type)?app(\App\Cms\Routing\UrlRegistry::class)->pathFor($record->content_id):null;
    }
    $path=\App\Cms\Core\Security\UrlSafety::localPath($item['path']??'');
    if(!$path)return null;
    if(preg_match('~^/forms/([a-z0-9-]+)$~D',$path,$match))return CmsForm::query()->where('key',$match[1])->where('enabled',true)->exists()?$path:null;
    if($path==='/search'||$path==='/')return $path;
    if(preg_match('~^/catalog/([a-z0-9-]+)$~D',$path,$match))return app(\App\Cms\Routing\UrlRegistry::class)->archivePath($match[1],app()->getLocale()) ?? (app(\App\Cms\Content\TypeRegistry::class)->exists($match[1])?$path:null);
    $route=UrlRoute::query()->where('path',$path)->first();
    if(!$route)return null;
    $urls=app(\App\Cms\Routing\UrlRegistry::class);
    $kind=$route->target_kind??'content';
    if($kind==='content'){
        $record=PublishedContent::query()->where('content_id',$route->content_id)->first();
        return $record?$urls->pathFor($record->content_id):null;
    }
    if(in_array($kind,['post_archive','product_archive'],true))return $urls->archivePath(substr($kind,0,-8),(string)($route->locale??app()->getLocale()));
    if(in_array($kind,['post_category','product_category','tag'],true))return $urls->pathForTarget($kind,(int)$route->target_id,(string)($route->locale??app()->getLocale()));
    return null;
 }
 public function diagnostic(array $item):?string{
    if(!empty($item['content_id']))return PublishedContent::where('content_id',$item['content_id'])->exists()?null:'Nội dung chưa xuất bản hoặc không còn tồn tại.';
    $path=\App\Cms\Core\Security\UrlSafety::localPath($item['path']??'');
    if($path&&preg_match('~^/forms/([a-z0-9-]+)$~D',$path,$match)){
        return CmsForm::where('key',$match[1])->where('enabled',true)->exists()?null:(CmsForm::where('key',$match[1])->exists()?'Form đang tắt.':'Form không tồn tại.');
    }
    return $this->path($item)?null:'Đường dẫn không trỏ tới nội dung đang xuất bản hoặc route đang hoạt động.';
 }
}
