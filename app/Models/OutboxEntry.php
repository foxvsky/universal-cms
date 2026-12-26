<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class OutboxEntry extends Model {
    protected $table='cms_outbox';
    protected $fillable=['event','payload','status'];
    protected function casts(): array {return ['payload'=>'array','attempts'=>'integer'];}
}
