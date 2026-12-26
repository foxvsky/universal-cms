<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MenuAssignment extends Model {
    protected $table='menu_assignments';
    protected $fillable=['location','locale','menu_id'];
    public function menu(){return $this->belongsTo(Menu::class,'menu_id');}
}
