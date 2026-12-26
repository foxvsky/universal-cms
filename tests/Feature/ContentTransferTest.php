<?php
use App\Models\User;
use App\Models\Content;
use App\Cms\Content\{ContentService,TypeRegistry};
use App\Cms\Operations\ContentTransfer;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);
it('exports published content and imports drafts',function(){
    $actor=cmsActor();
    $svc=app(ContentService::class);
    $c=$svc->saveDraft($actor,'page',draft('Original','original'));
    $svc->publish($actor,$c);
    $file=sys_get_temp_dir().'/export-'.uniqid().'.json';
    app(ContentTransfer::class)->export($file);
    $doc=json_decode(file_get_contents($file),true);
    expect($doc['schema'])->toBe(1)->and(count($doc['items']))->toBe(1)->and(json_encode($doc))->not->toContain('password');
    expect(app(ContentTransfer::class)->import($file,$actor,true))->toBe(1)->and(Content::count())->toBe(2);
    expect($actor->allows('content.write'))->toBeTrue();
    unlink($file);
});
