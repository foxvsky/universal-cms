<?php

it('creates a scaffold file for a valid type',function(){
    $name='testmod'.uniqid();
    $this->artisan('cms:make',['type'=>'module','name'=>$name])->assertExitCode(0);
    expect(file_exists(storage_path('app/scaffolds/module/'.$name.'.php')))->toBeTrue();
});
it('rejects an invalid type',function(){
    $this->artisan('cms:make',['type'=>'bogus','name'=>'x'])->assertExitCode(1);
});
