<?php
namespace App\Cms\Appearance;
final class WidgetConditions {
 public function matches(array $rules,?string $type=null):bool {
    if(!empty($rules['locale'])&&$rules['locale']!==app()->getLocale())return false;
    if(!empty($rules['content_type'])&&$rules['content_type']!==$type)return false;
    if(!empty($rules['path'])&&$rules['path']!==('/'.trim(request()->path(),'/')))return false;
    return true;
 }
}
