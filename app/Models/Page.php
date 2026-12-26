<?php

namespace App\Models;

class Page extends ContentDetail
{
    protected $fillable = [
        'parent_id', 'excerpt', 'body', 'layout', 'custom_fields', 'blocks', 'template_key',
        'hero_media_id', 'hero_mobile_media_id',
    ];

    public function parent() { return $this->belongsTo(Content::class, 'parent_id'); }
}
