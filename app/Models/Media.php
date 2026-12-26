<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Media extends Model {
    protected $table='media';
    protected $fillable=['uuid','name','alt','disk','path','mime','width','height','size','sha256','is_private','owner_id','folder_id','title','caption','focal_x','focal_y','version','status','deleted_at','storage_profile_id'];
    protected function casts(): array {return ['is_private'=>'boolean','version'=>'integer','focal_x'=>'integer','focal_y'=>'integer'];}
    public function folder(){return $this->belongsTo(MediaFolder::class,'folder_id');}
    public function storageProfile(){return $this->belongsTo(StorageProfile::class,'storage_profile_id');}
}
