<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Slider extends Model {
    protected $table='sliders';
    protected $fillable=['key','name','items','autoplay','delay','loop','active','display_config'];
    protected function casts(): array {return ['display_config'=>'array','items'=>'array','autoplay'=>'boolean','loop'=>'boolean','active'=>'boolean'];}
    
}
