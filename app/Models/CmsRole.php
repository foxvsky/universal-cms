<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CmsRole extends Model {protected $table='cms_roles';protected $fillable=['key','name','permissions'];protected function casts(): array{return ['permissions'=>'array'];}}
