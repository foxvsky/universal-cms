<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Widget extends Model {
    protected $table='widgets';
    protected $fillable=['name','area','type','config','sort','active','conditions'];
    protected function casts(): array {return ['conditions'=>'array','config'=>'array','active'=>'boolean'];}
    
}
