<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class CmsLead extends Model {protected $table='cms_leads';protected $fillable=['form_id','payload','status','consented_at','consent_text','expires_at'];protected function casts(): array{return ['payload'=>'encrypted:array','consented_at'=>'datetime','expires_at'=>'datetime'];}}
