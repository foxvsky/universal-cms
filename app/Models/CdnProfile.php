<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CdnProfile extends Model {
    protected $table='cdn_profiles';
    protected $fillable=['key','storage_profile_id','driver','base_url','config_json','encrypted_credentials','active'];
    protected $hidden=['encrypted_credentials'];
    protected function casts(): array {return ['config_json'=>'array','encrypted_credentials'=>'encrypted:array','active'=>'boolean'];}
    public function storageProfile(){return $this->belongsTo(StorageProfile::class,'storage_profile_id');}
}
