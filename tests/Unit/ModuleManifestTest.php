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
it('excludes disabled modules',function(){
    config(['cms.modules'=>['users'=>['name'=>'Users','dependencies'=>[],'enabled'=>true],'settings'=>['name'=>'Settings','dependencies'=>['users'],'enabled'=>false]]]);
    $keys=\App\Cms\Core\ModuleManifest::load();
    expect($keys)->toBe(['users']);
});
it('refuses dependent of disabled module',function(){
    config(['cms.modules'=>['users'=>['name'=>'Users','dependencies'=>[],'enabled'=>false],'settings'=>['name'=>'Settings','dependencies'=>['users'],'enabled'=>true]]]);
    expect(fn()=>\App\Cms\Core\ModuleManifest::load())->toThrow(\RuntimeException::class);
});
it('refuses invalid module definition',function(){
    config(['cms.modules'=>['a'=>'Users']]);
    expect(fn()=>\App\Cms\Core\ModuleManifest::load())->toThrow(\RuntimeException::class);
});
