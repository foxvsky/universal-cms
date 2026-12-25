<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class UrlRoute extends Model {
    protected $table='url_registry';
    protected $fillable=['path','content_id','canonical'];
    protected function casts(): array {return ['canonical'=>'boolean'];}
    
}
