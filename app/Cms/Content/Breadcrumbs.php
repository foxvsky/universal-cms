<?php

namespace App\Cms\Content;

use App\Cms\Routing\UrlRegistry;
use App\Models\{Content, PublishedContent};
use Illuminate\Support\Facades\DB;

final class Breadcrumbs
{
    /** @return array<int,array{label:string,url:?string}> */
    public function forPublished(PublishedContent $record, array $snapshot): array
    {
        $urls = app(UrlRegistry::class);
        $items = [['label' => 'Trang chủ', 'url' => $urls->homepagePath((string) $record->locale)]];

        if ($record->type === 'page') {
            $chain = [];
            $seen = [$record->content_id];
            $cursor = DB::table('pages')->where('content_id', $record->content_id)->value('parent_id');
            while ($cursor) {
                $cid = (int) $cursor;
                if (in_array($cid, $seen, true)) break;
                $seen[] = $cid;
                $pub = PublishedContent::where('content_id', $cid)->first();
                if ($pub) {
                    $chain[] = ['label' => (string) ($pub->snapshot['title'] ?? $pub->title), 'url' => $urls->pathFor($cid)];
                }
                $cursor = DB::table('pages')->where('content_id', $cid)->value('parent_id');
            }
            foreach (array_reverse($chain) as $item) {
                $items[] = $item;
            }
        } else {
            $label = $record->type === 'product' ? 'Sản phẩm' : ($record->type === 'post' ? 'Tin tức' : 'Nội dung');
            $url = in_array($record->type,['product','post'],true) ? $urls->archivePath($record->type,(string)$record->locale) : null;
            $items[] = ['label' => $label, 'url' => $url];
            $termId=(int)($snapshot['term_id']??0);
            if($termId && ($term=\App\Models\Term::query()->find($termId))){
                $kind=match($term->taxonomy){'post_category'=>'post_category','product_category'=>'product_category','post_tag','product_tag','tag'=>'tag',default=>null};
                if($kind){
                    foreach($term->breadcrumb() as $termCrumb){
                        $termRecord=\App\Models\Term::query()->find($termCrumb['id']);
                        $termUrl=$termRecord?app(UrlRegistry::class)->pathForTarget($kind,(int)$termRecord->id,(string)$record->locale):null;
                        $items[]=['label'=>$termCrumb['name'],'url'=>$termUrl];
                    }
                }
            }
        }

        $items[] = ['label' => (string) ($snapshot['title'] ?? $record->title), 'url' => null];
        return $items;
    }
}
