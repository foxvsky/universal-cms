<?php
namespace App\Http\Controllers;
use App\Cms\Content\{ContentService,FieldEngine};
use App\Cms\Rendering\{BlockEngine,ShortcodeRenderer};
use App\Models\PublishedContent;
class ContentPreviewController {
 public function __invoke(string $token){
    $grant=app(ContentService::class)->findPreviewGrant($token);
    abort_unless($grant,404);
    $content=$grant->content; $revision=$grant->revision;
    abort_unless($content&&$revision,404);
    $snapshot=$revision->snapshot??[];
    $record=new PublishedContent([
        'content_id'=>$content->id,'type'=>$content->type,'title'=>$snapshot['title']??$content->title,
        'locale'=>$snapshot['locale']??$content->locale,'translation_group'=>$snapshot['translation_group']??$content->translation_group,
        'snapshot'=>$snapshot,'published_at'=>now(),
    ]);
    $blocks=app(BlockEngine::class)->render($snapshot['template_blocks']??[],$snapshot).app(BlockEngine::class)->render($snapshot['blocks']??[],$snapshot);
    $body=app(ShortcodeRenderer::class)->render($snapshot['body']??'').$blocks;
    $toc = [];
    if ($record->type === 'post') {
        $built = app(\App\Cms\Content\TableOfContents::class)->build($body);
        $body = $built['html'];
        $toc = $built['items'];
    }
    return response(view('cms.detail',['record'=>$record,'s'=>$snapshot,'body'=>$body,'toc'=>$toc,'canonical'=>'/preview']),200,['X-Robots-Tag'=>'noindex, nofollow','Cache-Control'=>'private, no-store']);
 }
}
