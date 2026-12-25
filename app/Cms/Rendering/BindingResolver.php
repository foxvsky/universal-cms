<?php
namespace App\Cms\Rendering;
use App\Cms\Core\Settings;
final class BindingResolver {
 public function resolve(string $path,array $snapshot):string {
    if(in_array($path,['site.name','site.hotline','site.description'],true))return Settings::publicText($path);
    if(preg_match('/^content\.(title|excerpt|price)$/D',$path,$m))$value=$snapshot[$m[1]]??'';
    elseif(preg_match('/^fields\.([a-z][a-z0-9_]*)$/D',$path,$m))$value=$snapshot['custom_fields'][$m[1]]??'';
    else return '';
    return is_scalar($value)?(string)$value:'';
 }
}
