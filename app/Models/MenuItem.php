<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MenuItem extends Model {
    protected $table='menu_items';
    protected $fillable=['menu_id','parent_id','target','flags','sort','schedule'];
    public function menu(){return $this->belongsTo(Menu::class,'menu_id');}
    public function parent(){return $this->belongsTo(self::class,'parent_id');}
}
