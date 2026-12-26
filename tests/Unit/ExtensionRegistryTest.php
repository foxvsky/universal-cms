<?php

class TestExtProvider implements \App\Cms\Extension\TrustedExtension {
    public function key():string{return 'testext';}
    public function components():array{
        $greet=function(array $props){return 'Hello '.($props['name']??'');};
        return ['greet'=>$greet];
    }
}

it('registers extension components from configured providers',function(){
    config(['cms.extensions'=>['TestExtProvider'=>'TestExtProvider']]);
    $registry=app(\App\Cms\Extension\ExtensionRegistry::class);
    $registry->boot();
    expect($registry->names())->toContain('testext-greet');
    expect($registry->render('testext-greet',['name'=>'World']))->toBe('Hello World');
});
it('refuses invalid extension contract',function(){
    config(['cms.extensions'=>['stdClass'=>'stdClass']]);
    $registry=app(\App\Cms\Extension\ExtensionRegistry::class);
    expect(fn()=>$registry->boot())->toThrow(\RuntimeException::class);
});
