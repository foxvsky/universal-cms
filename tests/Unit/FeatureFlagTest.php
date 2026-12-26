<?php

it('defaults to disabled for unknown keys',function(){
    expect(\App\Cms\Core\FeatureFlag::isEnabled('nonexistent'))->toBeFalse();
});
it('reads enabled flags from config',function(){
    config(['cms.features'=>['seo-dashboard'=>true,'legacy-widgets'=>false]]);
    expect(\App\Cms\Core\FeatureFlag::isEnabled('seo-dashboard'))->toBeTrue()
        ->and(\App\Cms\Core\FeatureFlag::isEnabled('legacy-widgets'))->toBeFalse()
        ->and(\App\Cms\Core\FeatureFlag::isEnabled('missing'))->toBeFalse();
});
