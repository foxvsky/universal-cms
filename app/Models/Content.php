<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Content extends Model {
    protected $table='contents';
    protected $fillable=['uuid','type','title','slug','custom_path','featured_media_id','gallery','related_ids','term_id','featured','seo_title','seo_description','noindex','toc_enabled','lock_version','published_revision_id','published_at','term_ids','locale','translation_group','schedule_at','scheduled_revision_id','scheduled_by','workflow','unpublish_at','archived_at','trashed_at'];
    protected function casts(): array {return ['term_ids'=>'array','schedule_at'=>'datetime','lock_version'=>'integer','scheduled_revision_id'=>'integer','gallery'=>'array','related_ids'=>'array','featured'=>'boolean','noindex'=>'boolean','toc_enabled'=>'boolean','published_at'=>'datetime','unpublish_at'=>'datetime','archived_at'=>'datetime','trashed_at'=>'datetime'];}
    // Legacy columns are deliberately hidden and not mass assignable.
    protected $hidden = ['excerpt','body','hero_media_id','hero_mobile_media_id','sku','price','layout','custom_fields','blocks','template_key'];
    public function product(){return $this->hasOne(Product::class);}
    public function post(){return $this->hasOne(Post::class);}
    public function page(){return $this->hasOne(Page::class);}
    public function customEntry(){return $this->hasOne(CustomEntry::class);}
    public function revisions(){return $this->hasMany(ContentRevision::class);}
    public function featuredMedia(){return $this->belongsTo(Media::class,'featured_media_id');}
}
