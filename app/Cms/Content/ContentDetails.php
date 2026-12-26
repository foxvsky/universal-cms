<?php

namespace App\Cms\Content;

use App\Models\{Content, ContentDetail};
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Arr;

/** Owns subtype routing; never falls back to frozen V0.2 columns. */
final class ContentDetails
{
    public const FIELDS = ['excerpt', 'body', 'layout', 'custom_fields', 'blocks',
        'template_key', 'hero_media_id', 'hero_mobile_media_id', 'sku', 'price', 'sale_price', 'currency', 'parent_id'];

    public function relation(Content $content): HasOne
    {
        return match ($content->type) {
            'product' => $content->product(),
            'post' => $content->post(),
            'page' => $content->page(),
            default => $content->customEntry(),
        };
    }

    public function read(Content $content): array
    {
        $detail = $this->relation($content)->firstOrFail();
        return array_replace(array_fill_keys(self::FIELDS, null), $detail->only($detail->getFillable()));
    }

    /** Called only inside ContentService's locked draft transaction. */
    public function write(Content $content, array $validated, bool $creating): ContentDetail
    {
        $relation = $this->relation($content);
        $values = Arr::only($validated, $relation->getRelated()->getFillable());
        if ($creating) {
            return $relation->create($values);
        }
        $detail = $relation->firstOrFail();
        $detail->fill($values)->save();
        return $detail;
    }

    public function formData(Content $content, array $identity): array
    {
        return array_replace($identity, $this->read($content));
    }
}
