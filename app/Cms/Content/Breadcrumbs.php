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
        $items = [['label' => 'Trang chủ', 'url' => '/']];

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
                    $chain[] = ['label' => (string) ($pub->snapshot['title'] ?? $pub->title), 'url' => app(UrlRegistry::class)->pathFor($cid)];
                }
                $cursor = DB::table('pages')->where('content_id', $cid)->value('parent_id');
            }
            foreach (array_reverse($chain) as $item) {
                $items[] = $item;
            }
        } else {
            $label = $record->type === 'product' ? 'Sản phẩm' : ($record->type === 'post' ? 'Bài viết' : 'Nội dung');
            $url = app(\App\Cms\Content\TypeRegistry::class)->exists($record->type) ? '/catalog/' . $record->type : null;
            $items[] = ['label' => $label, 'url' => $url];
        }

        $items[] = ['label' => (string) ($snapshot['title'] ?? $record->title), 'url' => null];
        return $items;
    }
}
