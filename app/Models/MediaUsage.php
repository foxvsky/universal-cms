<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MediaUsage extends Model {
    protected $table='media_usages';
    protected $fillable=['media_id','owner_alias','owner_id','revision_id','role','sort_order'];
    public function media(){return $this->belongsTo(Media::class,'media_id');}
}
