<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class PublishedContent extends Model {
    protected $table='published_contents';
    protected $fillable=['content_id','revision_id','type','title','term_id','price','featured','snapshot','published_at','locale','translation_group'];
    protected function casts(): array {return ['snapshot'=>'array','featured'=>'boolean','published_at'=>'datetime','price'=>'decimal:4'];}
    public function content(){return $this->belongsTo(Content::class);}
    public function scopeOfType($query,string $type){return $query->where('type',$type);}
}
