<?php

namespace App\Cms\Content;

use Illuminate\Support\Str;

final class TableOfContents
{
    /**
     * @return array{html:string,items:array<int,array{id:string,text:string,level:int,index:int}>}
     */
    public function build(string $html): array
    {
        $html = trim($html);
        if ($html === '') {
            return ['html' => '', 'items' => []];
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="toc-root">' . $html . '</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('toc-root');
        if (!$root) {
            return ['html' => $html, 'items' => []];
        }

        $items = [];
        $used = [];
        $xpath = new \DOMXPath($dom);
        $nodes = $xpath->query('.//h2|.//h3|.//h4', $root);
        if ($nodes) {
            foreach ($nodes as $node) {
                if (!$node instanceof \DOMElement) continue;
                $text = trim(preg_replace('/\s+/u', ' ', $node->textContent ?? '') ?? '');
                if ($text === '') continue;
                $level = (int) substr($node->tagName, 1);
                $base = Str::slug($text);
                if ($base === '') $base = 'section';
                $id = $base;
                $i = 2;
                while (in_array($id, $used, true)) {
                    $id = $base . '-' . $i;
                    $i++;
                }
                $used[] = $id;
                $node->setAttribute('id', $id);
                $items[] = ['id' => $id, 'text' => $text, 'level' => $level, 'index' => count($items)];
            }
        }

        $out = '';
        foreach ($root->childNodes as $child) {
            $out .= $dom->saveHTML($child);
        }

        return ['html' => $out, 'items' => $items];
    }

    /** @param array<int, array{id:string,text:string,level:int,index?:int}> $items */
    public function nest(array $items): array
    {
        $tree = [];
        $parents = [&$tree];
        $levels = [];

        foreach ($items as $item) {
            $level = max(2, min(4, (int) $item['level']));
            while (count($levels) > 0 && end($levels) >= $level) {
                array_pop($levels);
                array_pop($parents);
            }

            $node = $item + ['children' => []];
            $index = count($parents) - 1;
            $parents[$index][] = $node;
            $childIndex = array_key_last($parents[$index]);
            $parents[] = &$parents[$index][$childIndex]['children'];
            $levels[] = $level;
        }

        return $tree;
    }
}
