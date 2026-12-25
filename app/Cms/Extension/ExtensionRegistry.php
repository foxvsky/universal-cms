<?php
namespace App\Cms\Extension;
final class ExtensionRegistry {
 private array $components=[];
 private array $keys=[];
 public function boot():void {
    \App\Cms\Core\ModuleManifest::load();
    foreach(config('cms.extensions',[]) as $class){
        $provider=app($class);
        if(!$provider instanceof TrustedExtension)throw new \RuntimeException('Invalid extension contract');
        $key=$provider->key();
        if(!preg_match('/^[a-z][a-z0-9_-]{0,40}$/D',$key)||isset($this->keys[$key]))throw new \RuntimeException('Invalid or duplicate extension key');
        $this->keys[$key]=true;
        foreach($provider->components() as $name=>$handler){
            if(!preg_match('/^[a-z][a-z0-9_-]{0,40}$/D',$name)||!is_callable($handler))throw new \RuntimeException('Invalid extension component');
            $this->components[$key.'-'.$name]=$handler;
        }
    }
 }
 public function render(string $name,array $props):string{return isset($this->components[$name])?(string)($this->components[$name])($props):'';}
 public function names():array{return array_keys($this->components);}
}
