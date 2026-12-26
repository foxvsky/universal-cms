<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Menu extends Model {
    protected $table='menus';
    protected $fillable=['key','name','items'];
    protected function casts(): array {return ['items'=>'array'];}
    public function items(){return $this->hasMany(\App\Models\MenuItem::class,'menu_id');}
}
