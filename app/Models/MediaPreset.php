<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MediaPreset extends Model {
    protected $table='media_presets';
    protected $fillable=['key','width','height','mode','quality'];
    protected function casts(): array {return [];}
    
}
