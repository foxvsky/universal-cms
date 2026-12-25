<?php
namespace App\Http\Controllers;
use App\Models\{Media,MediaVariant};
use Illuminate\Support\Facades\Storage;
class MediaController {
 public function __invoke(string $uuid,string $variant='original'){
    $m=Media::where('uuid',$uuid)->firstOrFail();
    if($m->is_private){$user=auth()->user();abort_unless($user && $user->active && ($user->role==='super_admin'||($user->allows('media.read')&&(int)$m->owner_id===(int)$user->id)),404);abort_if(config('security.require_mfa')&&!$user->getAppAuthenticationSecret(),404);}
    $path=$m->path;$mime=$m->mime;
    if($variant!=='original'){$v=MediaVariant::where('media_id',$m->id)->findOrFail($variant);$path=$v->path;$mime='image/webp';foreach(\App\Cms\Core\Security\ImageUploadSecurity::EXTENSIONS as $candidate=>$extensions){if(in_array(strtolower(pathinfo($path,PATHINFO_EXTENSION)),$extensions,true)){$mime=$candidate;break;}}}
    $prefix=$m->is_private?'private-media':'media';
    abort_unless(in_array($m->disk,['local','s3'],true)&&(!$m->is_private||$m->disk==='local'),404);
    abort_unless(isset(\App\Cms\Core\Security\ImageUploadSecurity::EXTENSIONS[$mime])
        && in_array(strtolower(pathinfo($path,PATHINFO_EXTENSION)),\App\Cms\Core\Security\ImageUploadSecurity::EXTENSIONS[$mime],true)
        && str_starts_with($path,$prefix.'/'.$m->uuid.'/')
        && preg_match('~^[a-zA-Z0-9/_\.-]+$~D',$path)&&!str_contains($path,'..'),404);
    $disk=Storage::disk($m->disk);
    abort_unless($disk->exists($path),404);
    return response()->stream(function()use($disk,$path){$stream=$disk->readStream($path);if(is_resource($stream)){fpassthru($stream);fclose($stream);}},200,['Content-Type'=>$mime,'X-Content-Type-Options'=>'nosniff','Cache-Control'=>$m->is_private?'private, no-store':'public, max-age=3600']);
 }
}
