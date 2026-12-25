<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Term extends Model {
    protected $table='terms';
    protected $fillable=['taxonomy','parent_id','name','slug'];
    protected function casts(): array {return [];}
    
}
