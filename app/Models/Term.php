<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Term extends Model {
    protected $table='terms';
    protected $fillable=['taxonomy','parent_id','name','slug'];

    public function parent() { return $this->belongsTo(self::class, 'parent_id'); }
    public function children() { return $this->hasMany(self::class, 'parent_id'); }

    protected static function booted(): void
    {
        static::saving(function (self $term) {
            if ($term->parent_id && $term->wouldCreateCycle((int) $term->parent_id)) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'parent_id' => 'Danh mục cha không hợp lệ (tạo vòng lặp).',
                ]);
            }
        });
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
