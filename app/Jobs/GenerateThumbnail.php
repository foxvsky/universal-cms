<?php
namespace App\Jobs;
use App\Models\{Media,MediaPreset};
use App\Cms\Media\ThumbnailService;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Queue\Queueable;
class GenerateThumbnail implements ShouldQueue {
 use Queueable;
 public int $tries=3;
 public int $timeout=60;
 public function __construct(public int $mediaId,public int $presetId,public ?string $mediaSha=null,public ?int $presetVersion=null){}
 public function handle(ThumbnailService $service): void {
    $m=Media::find($this->mediaId);$p=MediaPreset::find($this->presetId);
    if(!$m||!$p) return;
    // Recheck immutable versions before publishing: stale jobs are dropped.
    if($this->mediaSha!==null&&!hash_equals($this->mediaSha,(string)$m->sha256)) return;
    if($this->presetVersion!==null&&$this->presetVersion!==((int)($p->version??1))) return;
    $service->generate($m,$p);
 }
}
