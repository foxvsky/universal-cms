<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContentRevision extends Model {
    protected $table='content_revisions';
    protected $fillable=['content_id','revision_no','snapshot','actor_id'];
    protected function casts(): array {return ['snapshot'=>'array'];}
    
}
