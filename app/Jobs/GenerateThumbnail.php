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
 public function __construct(public int $mediaId,public int $presetId){}
 public function handle(ThumbnailService $service): void {
    $m=Media::find($this->mediaId);$p=MediaPreset::find($this->presetId);
    if($m && $p) $service->generate($m,$p);
 }
}
