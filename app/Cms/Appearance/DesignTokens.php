<?php
namespace App\Cms\Appearance;
use App\Cms\Core\Settings;
final class DesignTokens {
 public function css():string {
    $a=Settings::get('theme.primary','#2d5b49');$b=Settings::get('theme.secondary','#b68b55');
    $a=preg_match('/^#[0-9a-fA-F]{6}$/D',(string)$a)?$a:'#2d5b49';$b=preg_match('/^#[0-9a-fA-F]{6}$/D',(string)$b)?$b:'#b68b55';
    $r=max(0,min(32,(int)Settings::get('theme.radius',12)));
    return "--cms-primary:{$a};--cms-secondary:{$b};--cms-radius:{$r}px;";
 }
}
