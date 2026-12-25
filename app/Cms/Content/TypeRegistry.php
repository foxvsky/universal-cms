<?php
namespace App\Cms\Content;
use App\Models\ContentType;
final class TypeRegistry {
 public function options():array{return config('cms.types')+ContentType::where('enabled',true)->pluck('name','key')->all();}
 public function exists(string $key):bool{return array_key_exists($key,$this->options());}
 public function pattern(string $key):?string{return config('cms.patterns.'.$key)??ContentType::where('key',$key)->where('enabled',true)->value('pattern');}
}
