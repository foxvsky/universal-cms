<?php

namespace App\Cms\Core\Security;

final class UrlSafety
{
    public static function localPath(mixed $value): ?string
    {
        return is_string($value) && strlen($value) <= 240
            && preg_match('~^/(?:[a-z0-9][a-z0-9_-]*(?:/[a-z0-9][a-z0-9_-]*)*/?)?$~D', $value)
            ? $value : null;
    }

    public static function cdnBase(mixed $value): ?string
    {
        if (!is_string($value) || strlen($value) > 1000
            || !preg_match('~^https://[a-z0-9.-]+(?::443)?(?:/[a-zA-Z0-9/_-]*)?/?$~D', $value)) return null;
        $host = parse_url($value, PHP_URL_HOST);
        if (!$host || !filter_var($host, FILTER_VALIDATE_DOMAIN, FILTER_FLAG_HOSTNAME)) return null;
        return rtrim($value, '/');
    }

    public static function httpsOrigin(mixed $value): ?string
    {
        $base = self::cdnBase($value);
        if (!$base || parse_url($base, PHP_URL_PATH)) return null;
        return $base;
    }
}
