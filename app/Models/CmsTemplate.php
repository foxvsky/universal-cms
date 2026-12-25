<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CmsTemplate extends Model {protected $table='cms_templates';protected $fillable=['key','name','blocks'];protected function casts(): array{return ['blocks'=>'array'];}}
