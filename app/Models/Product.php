<?php

namespace App\Models;

class Product extends ContentDetail
{
    protected $fillable = [
        'excerpt', 'body', 'layout', 'custom_fields', 'blocks', 'template_key',
        'hero_media_id', 'hero_mobile_media_id', 'sku', 'price', 'sale_price', 'currency',
    ];

    protected function casts(): array
    {
        return parent::casts() + ['price' => 'decimal:4', 'sale_price' => 'decimal:4'];
    }
}
