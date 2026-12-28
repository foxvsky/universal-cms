<?php

namespace App\Cms\Appearance;

use App\Cms\Core\Security\ImageUploadSecurity;
use App\Cms\Core\Settings;
use App\Cms\Media\MediaUrl;
use App\Models\Media;

final class SiteBranding
{
    /** @return array{logo:?string,dark_logo:?string,favicon:string,alt:string,name:string} */
    public function resolve(): array
    {
        $name = trim((string) Settings::get('site.name', 'Universal CMS')) ?: 'Universal CMS';

        return [
            'logo' => $this->publicImageUrl('site.logo_media_id'),
            'dark_logo' => $this->publicImageUrl('site.logo_dark_media_id'),
            'favicon' => $this->publicImageUrl('site.favicon_media_id') ?? asset('favicon.svg'),
            'alt' => $name,
            'name' => $name,
        ];
    }

    private function publicImageUrl(string $key): ?string
    {
        $id = filter_var(Settings::get($key, ''), FILTER_VALIDATE_INT);
        if (! $id || $id < 1) {
            return null;
        }

        $media = Media::query()->whereKey($id)->where('is_private', false)->where('status', 'active')->first();
        if (! $media || ! isset(ImageUploadSecurity::EXTENSIONS[$media->mime])) {
            return null;
        }

        $url = app(MediaUrl::class)->url((int) $media->id);

        return $url ? $url.(str_contains($url, '?') ? '&' : '?').'v='.$media->version : null;
    }
}
