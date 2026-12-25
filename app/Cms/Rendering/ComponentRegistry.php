<?php
namespace App\Cms\Rendering;
use App\Cms\Content\QueryEngine;
use App\Cms\Media\MediaUrl;
use App\Models\{Slider,Menu};
use App\Cms\Core\Settings;
final class ComponentRegistry {
 private function listing(string $key,array $props):string{
    $type=$key==='products'?'product':($key==='latest_posts'?'post':(string)($props['source']??'product'));
    if(!app(\App\Cms\Content\TypeRegistry::class)->exists($type))return '';
    $order=(string)($props['order']??'latest');if(!in_array($order,['latest','featured','name','price_asc'],true))return '';
    return view('cms.cards',['records'=>app(QueryEngine::class)->listing($type,min(24,max(1,(int)($props['limit']??8))),isset($props['term'])?(int)$props['term']:null,$order)])->render();
 }
 public function render(string $key,array $props=[]): string {
    return match($key){
        'products','latest_posts','listing'=>$this->listing($key,$props),
        'form'=>($form=\App\Models\CmsForm::where('key',(string)($props['name']??''))->where('enabled',true)->first())?view('cms.form',compact('form'))->render():'',
        
        'slider'=>($slider=Slider::where('key',(string)($props['name']??''))->where('active',true)->first()) ? view('cms.slider',compact('slider'))->render():'',
        'menu'=>($menu=Menu::where('key',(string)($props['name']??'primary'))->first()) ? view('cms.menu',compact('menu'))->render():'',
        'image'=>($url=app(MediaUrl::class)->url((int)($props['id']??0),(string)($props['preset']??'original'))) ? '<img loading="lazy" alt="" src="'.e($url).'">':'',
        'site_setting'=>e(Settings::publicText((string)($props['key']??''))),
        'text'=>'<p>'.e($props['text']??'').'</p>',
        default=>app(\App\Cms\Extension\ExtensionRegistry::class)->render($key,$props),
    };
 }
}
