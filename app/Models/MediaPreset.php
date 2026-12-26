<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MediaPreset extends Model {
    protected $table='media_presets';
    protected $fillable=['key','width','height','mode','quality','format','watermark_media_id','version','auto'];
    protected function casts(): array {return ['auto'=>'boolean','version'=>'integer','watermark_media_id'=>'integer'];}
    protected static function booted(): void {
        static::updating(function (MediaPreset $preset) {
            if ($preset->isDirty(['width','height','mode','quality','format','watermark_media_id'])) {
                $preset->version = ((int)($preset->getOriginal('version') ?? 1)) + 1;
            }
        });
    }
    public function watermark(){return $this->belongsTo(Media::class,'watermark_media_id');}
    public function assignments(){return $this->hasMany(MediaPresetAssignment::class,'preset_id');}
}
