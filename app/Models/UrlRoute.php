<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class UrlRoute extends Model {
    protected $table='url_registry';
    protected $fillable=['path','content_id','target_kind','target_id','locale','canonical','redirect_path','status_code'];
    protected function casts(): array {return ['canonical'=>'boolean','target_id'=>'integer','status_code'=>'integer'];}
    
}
