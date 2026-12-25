<?php
namespace App\Cms\Media;
use App\Models\{Media,MediaPreset,MediaVariant};
use App\Cms\Core\Settings;
final class MediaUrl {
 public function url(?int $id,string $preset='original'): ?string {
    if(!$id || !($m=Media::find($id)) || $m->is_private) return null;
    $variant=null;
    if($preset!=='original' && ($p=MediaPreset::where('key',$preset)->first())){
        $sig=app(ThumbnailService::class)->signature($m,$p);
        $variant=MediaVariant::where(['media_id'=>$id,'preset'=>$preset,'signature'=>$sig])->first();
    }
    $path=$variant?->path??$m->path;
    $mime=$m->mime;
    if($variant){$mime='image/webp';foreach(\App\Cms\Core\Security\ImageUploadSecurity::EXTENSIONS as $candidate=>$extensions){if(in_array(strtolower(pathinfo($path,PATHINFO_EXTENSION)),$extensions,true)){$mime=$candidate;break;}}}
    if(!isset(\App\Cms\Core\Security\ImageUploadSecurity::EXTENSIONS[$mime])||!in_array(strtolower(pathinfo($path,PATHINFO_EXTENSION)),\App\Cms\Core\Security\ImageUploadSecurity::EXTENSIONS[$mime],true))return null;
    if(!str_starts_with($path,'media/'.$m->uuid.'/')||str_contains($path,'..')||!preg_match('~^[a-zA-Z0-9/_\.-]+$~D',$path))return null;
    $cdn=(string)Settings::get('media.cdn_url','');
    if($m->disk==='s3' && \App\Cms\Core\Security\UrlSafety::cdnBase($cdn)){
        return rtrim($cdn,'/').'/'.$path;
    }
    return route('cms.media',['uuid'=>$m->uuid,'variant'=>$variant?->id??'original']);
 }
}
