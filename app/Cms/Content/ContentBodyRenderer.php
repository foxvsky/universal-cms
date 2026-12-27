<?php

namespace App\Cms\Content;

use App\Cms\Media\MediaUrl;
use App\Models\Media;

/** Resolves editor image IDs to authorized public media URLs at render time. */
final class ContentBodyRenderer
{
    /** @return array<int, int> */
    public function mediaIds(string $html): array
    {
        if (! str_contains($html, '<img')) return [];

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="content-body-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $ids = [];
        foreach ($dom->getElementsByTagName('img') as $image) {
            $id = filter_var($image->getAttribute('data-id'), FILTER_VALIDATE_INT);
            if (! $id || $id < 1) {
                throw \Illuminate\Validation\ValidationException::withMessages(['body' => 'Mỗi ảnh trong nội dung phải được chọn từ thư viện media.']);
            }
            $ids[] = $id;
        }
        return array_values(array_unique($ids));
    }

    public function render(string $html): string
    {
        if ($html === '' || ! str_contains($html, '<img')) {
            return $html;
        }

        $dom = new \DOMDocument('1.0', 'UTF-8');
        $previous = libxml_use_internal_errors(true);
        $dom->loadHTML('<?xml encoding="utf-8" ?><div id="content-body-root">'.$html.'</div>', LIBXML_HTML_NOIMPLIED | LIBXML_HTML_NODEFDTD);
        libxml_clear_errors();
        libxml_use_internal_errors($previous);

        $root = $dom->getElementById('content-body-root');
        if (! $root) {
            return '';
        }

        foreach (iterator_to_array($root->getElementsByTagName('img')) as $image) {
            if (! $image instanceof \DOMElement) {
                continue;
            }

            $id = filter_var($image->getAttribute('data-id'), FILTER_VALIDATE_INT);
            $media = $id ? Media::query()->whereKey($id)->where('is_private', false)->first() : null;
            $url = $media ? app(MediaUrl::class)->url((int) $media->id) : null;

            if (! $media || ! $url) {
                $image->parentNode?->removeChild($image);
                continue;
            }

            // Do not trust a client-supplied src. The media ID is authoritative.
            $image->setAttribute('src', $url);
            $image->setAttribute('alt', trim($image->getAttribute('alt')) ?: (string) ($media->alt ?: $media->title ?: $media->name));
            $image->setAttribute('loading', 'lazy');
            $image->setAttribute('decoding', 'async');
            if ($media->width && ! $image->hasAttribute('width')) $image->setAttribute('width', (string) $media->width);
            if ($media->height && ! $image->hasAttribute('height')) $image->setAttribute('height', (string) $media->height);
        }

        $out = '';
        foreach ($root->childNodes as $child) $out .= $dom->saveHTML($child);
        return $out;
    }
}
