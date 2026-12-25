<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class AuditEntry extends Model {protected $table='cms_audit';public $timestamps=false;protected $guarded=['*'];protected function casts():array{return ['created_at'=>'datetime'];}}
