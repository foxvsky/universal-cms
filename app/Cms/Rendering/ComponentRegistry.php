<?php
namespace App\Cms\Rendering;
use App\Cms\Content\QueryEngine;
use App\Cms\Media\MediaUrl;
use App\Models\Slider;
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
        'form'=>$this->form((string)($props['name']??'')),
        
        'slider'=>($slider=Slider::where('key',(string)($props['name']??''))->where('active',true)->first()) && app(\App\Cms\Appearance\SliderResolver::class)->items($slider) !== [] ? view('cms.slider',compact('slider'))->render():'',
        'menu'=>($menu=app(\App\Cms\Appearance\MenuResolver::class)->activeMenu((string)($props['name']??'primary'))) ? view('cms.menu',compact('menu'))->render():'',
        'image'=>($url=app(MediaUrl::class)->url((int)($props['id']??0),(string)($props['preset']??'original'))) ? '<img loading="lazy" alt="" src="'.e($url).'">':'',
        'site_setting'=>e(Settings::publicText((string)($props['key']??''))),
        'text'=>'<p>'.e($props['text']??'').'</p>',
        default=>app(\App\Cms\Extension\ExtensionRegistry::class)->render($key,$props),
    };
 }
 private function form(string $key):string{
    $form=\App\Models\CmsForm::query()->where('key',$key)->where('enabled',true)->first();
    if($form)return view('cms.form',compact('form'))->render();
    if(auth()->user()?->can('viewAny',\App\Models\CmsForm::class)){
        $reason=\App\Models\CmsForm::query()->where('key',$key)->exists()?'đang tắt':'không tồn tại';
        return '<div class="cms-component-warning" role="status">Form “'.e($key).'” '.$reason.'. Hãy kiểm tra cấu hình form trong Admin.</div>';
    }
    return '';
 }
}
