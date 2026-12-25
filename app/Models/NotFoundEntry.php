<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class NotFoundEntry extends Model {protected $table='cms_404_logs';public $timestamps=false;protected $guarded=['*'];protected function casts():array{return ['last_seen_at'=>'datetime'];}}
