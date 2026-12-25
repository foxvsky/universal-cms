<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CmsForm extends Model {protected $table='cms_forms';protected $fillable=['key','name','fields','enabled','consent_label','retention_days'];protected function casts(): array{return ['fields'=>'array','enabled'=>'boolean'];}}
