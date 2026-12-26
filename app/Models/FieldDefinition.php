<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FieldDefinition extends Model {
    protected $table='field_definitions';
    protected $fillable=['content_type','key','label','field_type','choices','conditions','required','is_public','sort'];
    protected function casts(): array{return ['choices'=>'array','conditions'=>'array','required'=>'boolean','is_public'=>'boolean'];}

    protected static function booted(): void
    {
        static::saving(function (self $field) {
            $conditions = $field->conditions;
            if (!is_array($conditions)) { $field->conditions = null; return; }
            $rw = $conditions['required_when'] ?? null;
            if (!is_array($rw) || empty($rw['field']) || empty($rw['operator'])) {
                $field->conditions = null;
                return;
            }
            $clean = [
                'field' => (string) $rw['field'],
                'operator' => (string) $rw['operator'],
            ];
            if (array_key_exists('value', $rw) && $rw['value'] !== null && $rw['value'] !== '') {
                $clean['value'] = $rw['value'];
            }
            $field->conditions = ['required_when' => $clean];
        });
    }
}
