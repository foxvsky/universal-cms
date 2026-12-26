<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContentPreviewGrant extends Model {
    protected $table='content_preview_grants';
    protected $fillable=['content_id','revision_id','token_hash','actor_id','expires_at'];
    protected $hidden=['token_hash'];
    protected function casts(): array {return ['expires_at'=>'datetime'];}
    public function content(){return $this->belongsTo(Content::class,'content_id');}
    public function revision(){return $this->belongsTo(ContentRevision::class,'revision_id');}
}
