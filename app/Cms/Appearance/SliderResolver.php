<?php
namespace App\Cms\Appearance;
use App\Models\Slider;
final class SliderResolver {
 public function items(Slider $slider):array {
    $config=$slider->display_config??[];$source=$config['source']??'manual';
    if(!in_array($source,['product','post'],true))return array_slice($slider->items??[],0,30);
    return app(\App\Cms\Content\QueryEngine::class)->listing($source,(int)($config['limit']??8))->map(fn($r)=>['title'=>$r->title,'description'=>$r->snapshot['excerpt']??'','media_id'=>$r->snapshot['featured_media_id']??null,'link'=>app(\App\Cms\Routing\UrlRegistry::class)->pathFor($r->content_id)])->all();
 }
}
