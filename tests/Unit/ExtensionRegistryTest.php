<?php

class TestExtProvider implements \App\Cms\Extension\TrustedExtension {
    public function key():string{return 'testext';}
    public function components():array{
        $greet=function(array $props){return 'Hello '.($props['name']??'');};
        return ['greet'=>$greet];
    }
}
class BadComponentProvider implements \App\Cms\Extension\TrustedExtension {
    public function key():string{return 'badext';}
    public function components():array{
        return ['Bad Name'=>function(){}];
    }
}
class DupKeyProvider implements \App\Cms\Extension\TrustedExtension {
    public function key():string{return 'testext';}
    public function components():array{return [];}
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
it('refuses duplicate extension key',function(){
    config(['cms.extensions'=>['TestExtProvider'=>'TestExtProvider','DupKeyProvider'=>'DupKeyProvider']]);
    $registry=app(\App\Cms\Extension\ExtensionRegistry::class);
    expect(fn()=>$registry->boot())->toThrow(\RuntimeException::class);
});
it('refuses invalid extension component name',function(){
    config(['cms.extensions'=>['BadComponentProvider'=>'BadComponentProvider']]);
    $registry=app(\App\Cms\Extension\ExtensionRegistry::class);
    expect(fn()=>$registry->boot())->toThrow(\RuntimeException::class);
});
