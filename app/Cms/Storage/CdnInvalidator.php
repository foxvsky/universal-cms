<?php
namespace App\Cms\Storage;
use App\Cms\Core\Settings;
use App\Cms\Core\Security\UrlSafety;
use App\Models\{CdnInvalidationLog, Media};

final class CdnInvalidator
{
    /** Record a pending CDN invalidation (actual purge runs in an operator worker, not inline). */
    public function queue(Media $media, array $paths): ?CdnInvalidationLog
    {
        $profileKey = null;
        $cdn = $media->storageProfile?->activeCdn();
        if ($cdn && UrlSafety::cdnBase($cdn->base_url)) {
            $profileKey = $cdn->key;
        } elseif (UrlSafety::cdnBase((string)Settings::get('media.cdn_url', ''))) {
            $profileKey = 'settings:media.cdn_url';
        } else {
            return null;
        }
        return CdnInvalidationLog::create([
            'subject_type' => 'media',
            'subject_id' => $media->id,
            'cdn_profile_key' => $profileKey,
            'paths' => array_values($paths),
            'state' => 'pending',
        ]);
    }
}
