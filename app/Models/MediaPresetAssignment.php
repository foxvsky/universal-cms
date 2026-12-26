<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MediaPresetAssignment extends Model {
    protected $table='media_preset_assignments';
    protected $fillable=['scope_type','scope_key','preset_id'];
    public function preset(){return $this->belongsTo(MediaPreset::class,'preset_id');}
}
