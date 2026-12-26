<?php
namespace App\Cms\Media;
use App\Models\{Media,MediaPreset,MediaVariant};
use App\Cms\Core\Settings;
use Illuminate\Support\Facades\Storage;
final class MediaUrl {
 /** CDN base for a media record: explicit media.cdn_url setting wins, else its profile's active CDN. */
 public function cdnBaseFor(Media $m): ?string {
    $setting = \App\Cms\Core\Security\UrlSafety::cdnBase((string)Settings::get('media.cdn_url',''));
    if ($setting) return $setting;
    $cdn = $m->storageProfile?->activeCdn();
    return $cdn ? \App\Cms\Core\Security\UrlSafety::cdnBase($cdn->base_url) : null;
 }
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
    // CDN only serves public objects on remote/profile storage; changing the base
    // setting or profile therefore reflects immediately on existing media.
    $cdn = $this->cdnBaseFor($m);
    if($cdn && ($m->disk==='s3' || $m->storage_profile_id)){
        return rtrim($cdn,'/').'/'.$path;
    }
    return route('cms.media',['uuid'=>$m->uuid,'variant'=>$variant?->id??'original']);
 }
 /**
  * URL for private media: the authorized app route for local storage, a short-lived
  * signed URL for remote disks. Never a CDN/public URL (no public fallback).
  */
 /** srcset built only from already-generated variants of allowed presets. */
 public function srcset(?int $id,array $presetKeys): ?string {
    if(!$id || !($m=Media::find($id)) || $m->is_private) return null;
    $parts=[];
    foreach(array_unique($presetKeys) as $key){
        $p=MediaPreset::where('key',$key)->first();
        if(!$p) continue;
        $sig=app(ThumbnailService::class)->signature($m,$p);
        if(!MediaVariant::where(['media_id'=>$id,'preset'=>$key,'signature'=>$sig])->exists()) continue;
        $url=$this->url($id,$key);
        if($url) $parts[]=$url.' '.((int)$p->width).'w';
    }
    return $parts?implode(', ',$parts):null;
 }
 /**
  * Thumbnail-only URL for pickers: resolves the generated variant (optionally
  * generating it on demand) and never falls back to the original/full-size file.
  * Returns null when no thumbnail preset exists or generation is unavailable,
  * so callers show a placeholder instead of loading the original.
  */
 public function thumbnailUrl(Media $m,string $preset='admin-thumb',bool $ensure=false): ?string {
    $p=MediaPreset::where('key',$preset)->first();
    if(!$p) return null;
    $sig=app(ThumbnailService::class)->signature($m,$p);
    $variant=MediaVariant::where(['media_id'=>$m->id,'preset'=>$preset,'signature'=>$sig])->first();
    if(!$variant && $ensure){
        try { $variant=app(ThumbnailService::class)->generate($m,$p); } catch (\Throwable) { return null; }
    }
    if(!$variant) return null;
    if($m->is_private){
        // Authorized app route serving the variant file; never a public/CDN URL.
        return route('cms.media',['uuid'=>$m->uuid,'variant'=>$variant->id]);
    }
    return $this->url($m->id,$preset);
 }
 public function signedUrl(Media $m,int $minutes=15): ?string {
    if (!$m->is_private) return $this->url($m->id);
    if ($m->disk==='local') {
        return route('cms.media',['uuid'=>$m->uuid,'variant'=>'original']);
    }
    try {
        return Storage::disk($m->disk)->temporaryUrl($m->path, now()->addMinutes(max(1,min($minutes,60))));
    } catch (\Throwable) {
        return null;
    }
 }
}
