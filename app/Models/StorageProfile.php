<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class StorageProfile extends Model {
    protected $table='storage_profiles';
    protected $fillable=['key','driver','config_json','encrypted_credentials','visibility','assigned_module','active'];
    protected $hidden=['encrypted_credentials'];
    protected function casts(): array {return ['config_json'=>'array','encrypted_credentials'=>'encrypted:array','active'=>'boolean'];}
    public function cdnProfiles(){return $this->hasMany(CdnProfile::class,'storage_profile_id');}
    public function activeCdn(): ?CdnProfile {return $this->cdnProfiles()->where('active',true)->first();}
    public function media(){return $this->hasMany(Media::class,'storage_profile_id');}
}
