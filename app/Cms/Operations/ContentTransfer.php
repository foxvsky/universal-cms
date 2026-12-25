<?php
namespace App\Cms\Operations;
use App\Models\{Content,PublishedContent,User};
use App\Cms\Content\{ContentService,TypeRegistry};
use Illuminate\Support\Facades\{DB,Validator};
final class ContentTransfer {
 public function export(string $file):void {
    $out=[];
    foreach(PublishedContent::whereIn('type',array_keys(app(TypeRegistry::class)->options()))->orderBy('id')->cursor() as $record){
        if(count($out)>=5000)throw new \RuntimeException('Export cap 5000 entries');
        $s=$record->snapshot;
        $out[]=['type'=>$record->type,'title'=>$s['title'],'slug'=>$s['slug'],'excerpt'=>$s['excerpt']??null,'body'=>$s['body']??'','locale'=>$record->locale,'layout'=>$s['layout']??'boxed','seo_title'=>$s['seo_title']??null,'seo_description'=>$s['seo_description']??null,'noindex'=>$s['noindex']??false,'price'=>$s['price']??null];
    }
    $handle=fopen($file,'x');if(!$handle)throw new \RuntimeException('Cannot create export; existing file preserved');
    chmod($file,0600);try{fwrite($handle,json_encode(['schema'=>1,'items'=>$out],JSON_THROW_ON_ERROR|JSON_PRETTY_PRINT|JSON_UNESCAPED_UNICODE));}finally{fclose($handle);}
 }
 public function import(string $file,User $actor,bool $apply=false):int {
    abort_unless($actor->allows('content.write'),403);
    if(!is_file($file)||filesize($file)>10*1024*1024)throw new \RuntimeException('Import must be <=10 MB');
    $doc=json_decode(file_get_contents($file),true,512,JSON_THROW_ON_ERROR);
    $v=Validator::make($doc,['schema'=>'required|in:1','items'=>'required|array|max:1000','items.*.type'=>'required|string','items.*.title'=>'required|string|max:250'])->validate();
    DB::beginTransaction();
    try{
        foreach($doc['items'] as $row){
            if(!is_array($row))throw new \RuntimeException('Invalid row');
            $input=array_intersect_key($row,array_flip(['title','slug','excerpt','body','locale','layout','seo_title','seo_description','noindex','price']));
            $input['layout']=$input['layout']??'boxed';
            app(ContentService::class)->saveDraft($actor,$row['type'],$input);
        }
        $count=count($doc['items']);if($apply)DB::commit();else DB::rollBack();return $count;
    }catch(\Throwable $e){DB::rollBack();throw $e;}
 }
}
