<?php

it('loads the valid module manifest',function(){
    $keys=\App\Cms\Core\ModuleManifest::load();
    expect($keys)->toBeArray()->toContain('users')->toContain('settings');
});
it('refuses missing dependency',function(){
    config(['cms.modules'=>['a'=>['name'=>'A','dependencies'=>['ghost']]]]);
    expect(fn()=>\App\Cms\Core\ModuleManifest::load())->toThrow(\RuntimeException::class);
});
it('refuses dependency cycle',function(){
    config(['cms.modules'=>['a'=>['name'=>'A','dependencies'=>['b']],'b'=>['name'=>'B','dependencies'=>['a']]]]);
    expect(fn()=>\App\Cms\Core\ModuleManifest::load())->toThrow(\RuntimeException::class);
});
it('refuses invalid module definition',function(){
    config(['cms.modules'=>['a'=>'Users']]);
    expect(fn()=>\App\Cms\Core\ModuleManifest::load())->toThrow(\RuntimeException::class);
});
