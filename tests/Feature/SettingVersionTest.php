<?php
use App\Models\Setting;
use App\Cms\Core\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Symfony\Component\HttpKernel\Exception\HttpException;
uses(RefreshDatabase::class);

it('versioned update accepts matching version and bumps version',function(){
    $row=Setting::create(['key'=>'site.name','value'=>'A']);
    $row=Settings::update('site.name','B',0);
    $row=Settings::update('site.name','C',1);
    expect($row->value)->toBe('C')->and((int)$row->version)->toBe(2);
    expect(Settings::get('site.name'))->toBe('C');
});
it('versioned update rejects stale version with 409',function(){
    $row=Setting::create(['key'=>'site.name','value'=>'A']);
    expect(fn()=>Settings::update('site.name','B',5))->toThrow(HttpException::class);
    expect(Settings::get('site.name'))->toBe('A');
});
