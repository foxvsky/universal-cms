<?php
use App\Models\{Media,MediaPreset};
use App\Cms\Media\ThumbnailService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
uses(RefreshDatabase::class);
it('generates a bounded versioned thumbnail and preserves original',function(){
 Storage::fake('local');$img=imagecreatetruecolor(120,80);ob_start();imagepng($img);$bytes=ob_get_clean();imagedestroy($img);
 Storage::disk('local')->put('media/test/original.png',$bytes);
 $m=Media::create(['uuid'=>'test','name'=>'test','disk'=>'local','path'=>'media/test/original.png','mime'=>'image/png','width'=>120,'height'=>80,'size'=>strlen($bytes),'sha256'=>hash('sha256',$bytes)]);
 $p=MediaPreset::create(['key'=>'card','width'=>60,'height'=>60,'mode'=>'cover','quality'=>80]);
 $svc=app(ThumbnailService::class);$a=$svc->generate($m,$p);$b=$svc->generate($m,$p);
 expect($a->id)->toBe($b->id)->and($a->width)->toBe(60)->and($a->height)->toBe(60);
 expect(Storage::disk('local')->get($m->path))->toBe($bytes);
});
