<?php
namespace App\Cms\Media;
use App\Jobs\GenerateThumbnail;
use App\Models\{Media,MediaPreset,MediaPresetAssignment,MediaVariant};
use Illuminate\Support\Facades\{Cache,Queue,Storage};
use Illuminate\Support\Str;
final class ThumbnailService {
 public function signature(Media $m,MediaPreset $p): string {return hash('sha256',implode('|',[$m->sha256,$p->key,$p->width,$p->height,$p->mode,$p->quality,$p->format??'auto',$p->watermark_media_id??0,$p->version??1]));}
 private function encodeFormat(MediaPreset $p): string {
    $format=strtolower((string)($p->format??'auto'));
    if($format==='auto') return function_exists('imagewebp')?'webp':'png';
    if($format==='webp'&&!function_exists('imagewebp')) throw new \RuntimeException('Codec WebP không khả dụng trên máy chủ này.');
    if($format==='avif'&&!function_exists('imageavif')) throw new \RuntimeException('Codec AVIF không khả dụng trên máy chủ này.');
    if(!in_array($format,['webp','avif','jpeg','png'],true)) throw new \InvalidArgumentException('Định dạng thumbnail không được hỗ trợ: '.$format);
    return $format;
 }
 private function encode($image,string $format,int $quality): array {
    ob_start();
    try {
        $ok=match($format){
            'webp'=>imagewebp($image,null,$quality),
            'avif'=>imageavif($image,null,$quality),
            'jpeg'=>imagejpeg($image,null,$quality),
            default=>imagepng($image,null,6),
        };
        $output=ob_get_contents();
    } finally { ob_end_clean(); }
    if(!$ok||!is_string($output)||$output==='') throw new \RuntimeException('Thumbnail encoder failed');
    $ext=['webp'=>'webp','avif'=>'avif','jpeg'=>'jpg','png'=>'png'][$format];
    return [$output,$ext,'image/'.$format];
 }
 public function generate(Media $m,MediaPreset $p): MediaVariant {
    if (!preg_match('/^[a-z0-9][a-z0-9_-]{0,63}$/D',$p->key) || $p->width<1 || $p->height<1 || $p->width>2000 || $p->height>2000 || !in_array($p->mode,['cover','contain','stretch'],true) || $p->quality<30 || $p->quality>100) throw new \InvalidArgumentException('Invalid preset');
    $format=$this->encodeFormat($p);
    $sig=$this->signature($m,$p);
    return Cache::lock('thumb:'.$m->id.':'.$sig,120)->block(10,function()use($m,$p,$sig,$format){
        $existing=MediaVariant::where(['media_id'=>$m->id,'preset'=>$p->key,'signature'=>$sig])->first();
        $disk=Storage::disk($m->disk);
        if ($existing && $disk->exists($existing->path)) return $existing;
        $security=app(\App\Cms\Core\Security\ImageUploadSecurity::class);
        [$source,$mime]=$security->decode($security->readBounded($disk->readStream($m->path)),pathinfo($m->path,PATHINFO_EXTENSION));
        if($mime!==$m->mime){imagedestroy($source);throw new \RuntimeException('Invalid stored media type');}
        $sw=imagesx($source);$sh=imagesy($source);
        if($p->mode==='stretch'){
            $cw=$sw;$ch=$sh;$sx=0;$sy=0;$w=(int)$p->width;$h=(int)$p->height;
        }elseif($p->mode==='cover'){
            $ratio=$p->width/$p->height;
            $cw=min($sw,(int)round($sh*$ratio));$ch=min($sh,(int)round($sw/$ratio));
            $fx=max(0,min(1000,(int)($m->focal_x??500)));$fy=max(0,min(1000,(int)($m->focal_y??500)));
            $sx=(int)round(($sw-$cw)*$fx/1000);$sy=(int)round(($sh-$ch)*$fy/1000);
            $scale=min(1,$p->width/$cw,$p->height/$ch);
            $w=max(1,(int)round($cw*$scale));$h=max(1,(int)round($ch*$scale));
        }else{
            $cw=$sw;$ch=$sh;$sx=0;$sy=0;
            $scale=min(1,$p->width/$cw,$p->height/$sh);
            $w=max(1,(int)round($cw*$scale));$h=max(1,(int)round($ch*$scale));
        }
        $dest=imagecreatetruecolor($w,$h);
        if($format==='jpeg'){imagefill($dest,0,0,imagecolorallocate($dest,255,255,255));}
        else{imagealphablending($dest,false);imagesavealpha($dest,true);}
        imagecopyresampled($dest,$source,0,0,$sx,$sy,$w,$h,$cw,$ch);
        imagedestroy($source);
        if($p->watermark_media_id && ($wm=Media::find($p->watermark_media_id)) && $disk->exists($wm->path)){
            [$wmImg]=$security->decode($security->readBounded($disk->readStream($wm->path)),pathinfo($wm->path,PATHINFO_EXTENSION));
            $targetW=max(1,(int)round($w*0.25));
            $targetH=max(1,(int)round(imagesy($wmImg)*$targetW/imagesx($wmImg)));
            $margin=max(2,(int)round($w*0.04));
            imagealphablending($dest,true);
            imagecopyresampled($dest,$wmImg,$w-$targetW-$margin,$h-$targetH-$margin,0,0,$targetW,$targetH,imagesx($wmImg),imagesy($wmImg));
            imagedestroy($wmImg);
        }
        [$output,$ext,$outMime]=$this->encode($dest,$format,(int)$p->quality);
        imagedestroy($dest);
        $checksum=hash('sha256',$output);
        $path=($m->is_private?'private-media':'media')."/{$m->uuid}/v{$m->version}/variants/{$p->key}/{$sig}.{$ext}";
        $tmp=$path.'.tmp-'.Str::uuid();
        $disk->put($tmp,$output,['visibility'=>'private','ContentType'=>$outMime]);
        try{
            if(hash('sha256',(string)$disk->get($tmp))!==$checksum) throw new \RuntimeException('Thumbnail checksum mismatch');
            $disk->move($tmp,$path);
        }catch(\Throwable $e){ $disk->delete($tmp); throw $e; }
        return MediaVariant::updateOrCreate(['media_id'=>$m->id,'preset'=>$p->key,'signature'=>$sig],['path'=>$path,'width'=>$w,'height'=>$h,'checksum'=>$checksum]);
    });
 }
 /** Synchronous on-demand generation for an allowed (existing) preset key. */
 public function ensure(Media $m,string $presetKey): ?MediaVariant {
    $p=MediaPreset::where('key',$presetKey)->first();
    return $p?$this->generate($m,$p):null;
 }
 /** Presets assigned to a scope ("module/theme/role"); falls back to auto presets. */
 public function forScope(?string $scopeType=null,?string $scopeKey=null) {
    if($scopeType&&$scopeKey){
        $assigned=MediaPresetAssignment::where(['scope_type'=>$scopeType,'scope_key'=>$scopeKey])->with('preset')->get()->pluck('preset')->filter();
        if($assigned->isNotEmpty()) return $assigned;
    }
    return MediaPreset::where('auto',true)->orderBy('key')->get();
 }
 /** Enqueue regeneration for every live media record; returns the number of jobs queued. */
 public function regenerateAll(MediaPreset $p): int {
    $count=0;
    Media::whereNull('deleted_at')->orderBy('id')->chunkById(200,function($chunk)use($p,&$count){
        foreach($chunk as $media){
            GenerateThumbnail::dispatch($media->id,$p->id,$media->sha256,(int)($p->version??1));
            $count++;
        }
    });
    return $count;
 }
}
