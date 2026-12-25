<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ContentType extends Model {protected $table='content_types';protected $fillable=['key','name','pattern','enabled'];protected function casts(): array{return ['enabled'=>'boolean'];}}
