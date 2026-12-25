<?php
namespace App\Cms\Media;
use App\Models\{Media,MediaPreset,MediaVariant};
use Illuminate\Support\Facades\{Cache,Storage};
final class ThumbnailService {
 public function signature(Media $m,MediaPreset $p): string {return hash('sha256',implode('|',[$m->sha256,$p->key,$p->width,$p->height,$p->mode,$p->quality]));}
 public function generate(Media $m,MediaPreset $p): MediaVariant {
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/D',$p->key) || $p->width<1 || $p->height<1 || $p->width>2000 || $p->height>2000 || !in_array($p->mode,['cover','contain'],true) || $p->quality<30 || $p->quality>100) throw new \InvalidArgumentException('Invalid preset');
    $sig=$this->signature($m,$p);
    return Cache::lock('thumb:'.$m->id.':'.$sig,120)->block(10,function()use($m,$p,$sig){
        $existing=MediaVariant::where(['media_id'=>$m->id,'preset'=>$p->key,'signature'=>$sig])->first();
        $disk=Storage::disk($m->disk);
        if ($existing && $disk->exists($existing->path)) return $existing;
        $security=app(\App\Cms\Core\Security\ImageUploadSecurity::class);
        [$source,$mime]=$security->decode($security->readBounded($disk->readStream($m->path)),pathinfo($m->path,PATHINFO_EXTENSION));
        if($mime!==$m->mime){imagedestroy($source);throw new \RuntimeException('Invalid stored media type');}
        $sw=imagesx($source);$sh=imagesy($source);
        if($p->mode==='cover'){
            $ratio=$p->width/$p->height;
            $cw=min($sw,(int)round($sh*$ratio));$ch=min($sh,(int)round($sw/$ratio));
            $cw=max(1,$cw);$ch=max(1,$ch);
            $scale=min(1,$p->width/$cw,$p->height/$ch);
        }else{$cw=$sw;$ch=$sh;$scale=min(1,$p->width/$sw,$p->height/$sh);}
        $w=max(1,(int)round($cw*$scale));$h=max(1,(int)round($ch*$scale));
        $dest=imagecreatetruecolor($w,$h);imagealphablending($dest,false);imagesavealpha($dest,true);
        imagecopyresampled($dest,$source,0,0,(int)(($sw-$cw)/2),(int)(($sh-$ch)/2),$w,$h,$cw,$ch);
        $useWebp=function_exists('imagewebp');
        ob_start();$ok=$useWebp?imagewebp($dest,null,$p->quality):imagepng($dest);$output=ob_get_clean();imagedestroy($source);imagedestroy($dest);
        if(!$ok || !$output) throw new \RuntimeException('Thumbnail encoder failed');
        $ext=$useWebp?'webp':'png';
        $path=($m->is_private?'private-media':'media')."/{$m->uuid}/v1/variants/{$p->key}/{$sig}.{$ext}";
        $disk->put($path,$output,['visibility'=>'private','ContentType'=>'image/'.$ext]);
        return MediaVariant::updateOrCreate(['media_id'=>$m->id,'preset'=>$p->key,'signature'=>$sig],['path'=>$path,'width'=>$w,'height'=>$h]);
    });
 }
}
