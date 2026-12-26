<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class MediaFolder extends Model {
    protected $table='media_folders';
    protected $fillable=['parent_id','name','sort_order','owner_id'];
    public function parent(){return $this->belongsTo(self::class,'parent_id');}
    public function children(){return $this->hasMany(self::class,'parent_id')->orderBy('sort_order');}
    public function media(){return $this->hasMany(Media::class,'folder_id');}
    public function owner(){return $this->belongsTo(User::class,'owner_id');}
    /** True when $candidateId is this folder or one of its descendants (would create a cycle). */
    public static function wouldCycle(int $folderId,?int $candidateId):bool{
        $cursor=$candidateId;
        $guard=0;
        while($cursor!==null && $guard++<100){
            if($cursor===$folderId)return true;
            $cursor=self::whereKey($cursor)->value('parent_id');
        }
        return false;
    }
    public function depth():int{
        $depth=0;$cursor=$this->parent_id;$guard=0;
        while($cursor!==null && $guard++<100){$depth++;$cursor=self::whereKey($cursor)->value('parent_id');}
        return $depth;
    }
}
