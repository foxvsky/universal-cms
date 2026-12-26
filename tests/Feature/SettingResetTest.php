<?php
use App\Models\Setting;
use App\Cms\Core\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
uses(RefreshDatabase::class);

it('resets a setting to its default',function(){
    $row=Setting::create(['key'=>'site.name','value'=>'Modified Name']);
    expect(Settings::get('site.name'))->toBe('Modified Name');
    Settings::reset('site.name');
    expect(Settings::get('site.name'))->toBe('Universal CMS');
});
it('rejects reset for unknown setting key',function(){
    expect(fn()=>Settings::reset('not.a.setting'))->toThrow(\RuntimeException::class);
});
it('defaults match installer defaults',function(){
    $defaults=Settings::defaults();
    expect($defaults['site.name'])->toBe('Universal CMS')
        ->and($defaults['url.product'])->toBe('/san-pham/{slug}')
        ->and($defaults['url.page'])->toBe('/{slug}');
});
