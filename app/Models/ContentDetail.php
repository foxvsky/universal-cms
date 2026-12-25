<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

abstract class ContentDetail extends Model
{
    protected $primaryKey = 'content_id';
    public $incrementing = false;
    protected $keyType = 'int';

    protected $fillable = [
        'excerpt', 'body', 'layout', 'custom_fields', 'blocks', 'template_key',
        'hero_media_id', 'hero_mobile_media_id',
    ];

    protected function casts(): array
    {
        return ['custom_fields' => 'array', 'blocks' => 'array', 'hero_media_id' => 'integer', 'hero_mobile_media_id' => 'integer'];
    }

    public function content(): BelongsTo
    {
        return $this->belongsTo(Content::class);
    }
}
