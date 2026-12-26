<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CdnInvalidationLog extends Model {
    protected $table='cdn_invalidation_logs';
    protected $fillable=['subject_type','subject_id','cdn_profile_key','paths','state','attempts','error_redacted'];
    protected function casts(): array {return ['paths'=>'array','attempts'=>'integer'];}
}
