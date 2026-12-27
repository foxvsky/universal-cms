<?php
namespace App\Cms\Appearance;
use App\Models\Slider;
final class SliderResolver {
 public function items(Slider $slider):array {
    $config=$slider->display_config??[];$source=$config['source']??'manual';
        if(!in_array($source,['product','post'],true))return collect(array_slice($slider->items??[],0,30))->map(function($item){
        if(!is_array($item))return null;
        $mediaId=(int)($item['media_id']??$item['image_id']??0);
        $media=$mediaId?\App\Models\Media::query()->whereKey($mediaId)->where('is_private',false)->first():null;
        if(!$media)return null;
        $item['media_id']=(int)$media->id;
        $item['description']=(string)($item['description']??$item['subtitle']??'');
        $rawLink=$item['link']??'';
        $item['link']=app(MenuResolver::class)->path(['path'=>$rawLink]);
        $item['link_warning']=$rawLink!==''&&!$item['link'];
        return $item;
    })->filter()->values()->all();
    return app(\App\Cms\Content\QueryEngine::class)->listing($source,(int)($config['limit']??8))->map(fn($r)=>['title'=>$r->title,'description'=>$r->snapshot['excerpt']??'','media_id'=>$r->snapshot['featured_media_id']??null,'link'=>app(\App\Cms\Routing\UrlRegistry::class)->pathFor($r->content_id)])->all();
 }
}
