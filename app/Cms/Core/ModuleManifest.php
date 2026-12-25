<?php
namespace App\Cms\Core;
final class ModuleManifest {
 public static function load(): array {
  $defs=config('cms.modules',[]);
  if(!is_array($defs)||count($defs)===0)throw new \RuntimeException('Module manifest is empty');
  foreach($defs as $key=>$def){
   if(!is_string($key)||!is_array($def)||!isset($def['name'])||!is_string($def['name']))throw new \RuntimeException('Invalid module definition: '.(is_string($key)?$key:'?'));
  }
  foreach($defs as $key=>$def){
   foreach(($def['dependencies']??[]) as $dep){
    if(!isset($defs[$dep]))throw new \RuntimeException('Module '.$key.' missing dependency '.$dep);
   }
  }
  $indeg=[];$adj=[];foreach(array_keys($defs) as $k){$indeg[$k]=0;$adj[$k]=[];}
  foreach($defs as $key=>$def){
   foreach(($def['dependencies']??[]) as $dep){$adj[$dep][]=$key;$indeg[$key]++;}
  }
  $queue=[];foreach($indeg as $k=>$d)if($d===0)$queue[]=$k;$done=0;
  while($queue){$k=array_shift($queue);$done++;foreach($adj[$k] as $m)if(--$indeg[$m]===0)$queue[]=$m;}
  if($done!==count($defs))throw new \RuntimeException('Module dependency cycle detected');
  return array_keys($defs);
 }
 public static function definitions(): array{return config('cms.modules',[]);}
}
