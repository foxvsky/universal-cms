<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class FieldDefinition extends Model {
    protected $table='field_definitions';
    protected $fillable=['content_type','key','label','field_type','choices','conditions','required','is_public','sort'];
    protected function casts(): array{return ['choices'=>'array','conditions'=>'array','required'=>'boolean','is_public'=>'boolean'];}
}
