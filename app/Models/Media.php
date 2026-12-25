<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Media extends Model {
    protected $table='media';
    protected $fillable=['uuid','name','alt','disk','path','mime','width','height','size','sha256','is_private','owner_id'];
    protected function casts(): array {return ['is_private'=>'boolean'];}
    
}
