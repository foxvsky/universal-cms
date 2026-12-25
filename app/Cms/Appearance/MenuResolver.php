<?php
namespace App\Cms\Appearance;
final class MenuResolver {
 public function path(array $item):?string{
    if(!empty($item['content_id'])){
        $record=\App\Models\PublishedContent::where('content_id',$item['content_id'])->first();
        return $record&&app(\App\Cms\Content\TypeRegistry::class)->exists($record->type)?app(\App\Cms\Routing\UrlRegistry::class)->pathFor($record->content_id):null;
    }
    $path=$item['path']??'';
    return \App\Cms\Core\Security\UrlSafety::localPath($path);
 }
}
