<?php
namespace App\Cms\Content;
use App\Models\PublishedContent;
final class SeoResolver {
 public function schema(PublishedContent $record,string $canonical,?string $image):array{
    $s=$record->snapshot;$url=rtrim(config('app.url'),'/').$canonical;
    $type=match($record->type){'product'=>'Product','post'=>'Article',default=>'WebPage'};
    $data=['@context'=>'https://schema.org','@type'=>$type,'name'=>$s['title'],'url'=>$url];
    if(!empty($s['excerpt']))$data['description']=$s['excerpt'];
    if($image)$data['image']=$image;
    if($type==='Article'){$data['headline']=$s['title'];$data['datePublished']=$record->published_at->toAtomString();}
    if($type==='Product'&&!empty($s['sku']))$data['sku']=$s['sku'];
    // Catalog only: don't invent offers, stock, ratings or reviews.
    return $data;
 }
}
