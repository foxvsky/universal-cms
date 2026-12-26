<?php
namespace App\Cms\Core;
final class FeatureFlag {
    public static function isEnabled(string $key): bool {
        $features=config('cms.features',[]);
        if(!is_array($features)||!isset($features[$key]))return false;
        return (bool)($features[$key]??false);
    }
}
