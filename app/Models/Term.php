<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Term extends Model {
    protected $table='terms';
    protected $fillable=['taxonomy','parent_id','name','slug','noindex','description','image_media_id','seo_title','seo_description'];
    protected function casts(): array { return ['noindex' => 'boolean']; }

    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function children() { return $this->hasMany(self::class, 'parent_id'); }

    /** @return array<int, array{id:int,name:string,slug:string,taxonomy:string}> */
    public function breadcrumb(): array
    {
        $chain = [];
        $seen = [];
        $cursor = $this;
        while ($cursor) {
            if (in_array((int) $cursor->id, $seen, true)) break; // defensive
            $seen[] = (int) $cursor->id;
            $chain[] = ['id' => (int) $cursor->id, 'name' => (string) $cursor->name, 'slug' => (string) $cursor->slug, 'taxonomy' => (string) $cursor->taxonomy];
            $cursor = $cursor->parent_id ? self::query()->find($cursor->parent_id) : null;
        }
        return array_values(array_reverse($chain));
    }

    protected static function booted(): void
    {
        static::deleted(function (self $term): void {
            if (!\Illuminate\Support\Facades\Schema::hasColumn('url_registry', 'target_kind')) return;
            $kind = match ($term->taxonomy) {
                'post_category' => 'post_category',
                'product_category' => 'product_category',
                'post_tag', 'product_tag', 'tag' => 'tag',
                default => null,
            };
            if (! $kind) return;
            \Illuminate\Support\Facades\DB::transaction(function () use ($kind, $term): void {
                $routeIds = \Illuminate\Support\Facades\DB::table('url_registry')->where('target_kind', $kind)->where('target_id', $term->id)->pluck('id');
                \Illuminate\Support\Facades\DB::table('canonical_urls')->where('target_kind', $kind)->where('target_id', $term->id)->delete();
                \Illuminate\Support\Facades\DB::table('url_registry')->whereIn('id', $routeIds)->delete();
            });
        });

        static::saving(function (self $term) {
            if ($term->parent_id && $term->wouldCreateCycle((int) $term->parent_id)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'parent_id' => 'Danh mục cha không hợp lệ (tạo vòng lặp).',
                ]);
            }
        });
    }

    public function scopeIndexable($query)
    {
        return $query->where('noindex', false);
    }

    public function isIndexable(): bool
    {
        return !$this->noindex;
    }

    public function wouldCreateCycle(?int $parentId): bool
    {
        if ($parentId === null) return false;
        if ($this->exists && (int) $parentId === (int) $this->id) return true;
        $seen = $this->exists ? [(int) $this->id] : [];
        $cursor = $parentId;
        while ($cursor !== null) {
            $cid = (int) $cursor;
            if (in_array($cid, $seen, true)) return true;
            $seen[] = $cid;
            $cursor = self::whereKey($cid)->value('parent_id');
            $cursor = $cursor !== null ? (int) $cursor : null;
        }
        return false;
    }
}
