<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MediaVariant extends Model {
    protected $table='media_variants';
    protected $fillable=['media_id','preset','signature','path','width','height','checksum'];
    protected function casts(): array {return [];}
    
}
