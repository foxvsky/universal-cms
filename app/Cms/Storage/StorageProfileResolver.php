<?php
namespace App\Cms\Storage;
use App\Models\StorageProfile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class StorageProfileResolver
{
    public static function isAllowedDisk(string $disk): bool
    {
        return $disk === 'local' || $disk === 's3' || str_starts_with($disk, 'storage_profile_');
    }

    public function diskName(StorageProfile $profile): string
    {
        $safe = preg_replace('/[^a-zA-Z0-9_-]/', '_', $profile->key);
        return 'storage_profile_' . $safe;
    }

    /** Build the runtime disk config for a profile; credentials are merged in memory only. */
    public function diskConfig(StorageProfile $profile): array
    {
        $config = is_array($profile->config_json) ? $profile->config_json : [];
        $credentials = is_array($profile->encrypted_credentials) ? $profile->encrypted_credentials : [];
        $merged = array_merge(['key' => $credentials['key'] ?? null, 'secret' => $credentials['secret'] ?? null], $config);
        if (!empty($credentials['endpoint'])) $merged['endpoint'] = $credentials['endpoint'];
        if (!empty($credentials['region'])) $merged['region'] = $credentials['region'];
        if (!empty($credentials['bucket'])) $merged['bucket'] = $credentials['bucket'];
        if (array_key_exists('use_path_style_endpoint', $credentials)) $merged['use_path_style_endpoint'] = (bool)$credentials['use_path_style_endpoint'];

        return match ($profile->driver) {
            'local' => ['driver' => 'local', 'root' => $merged['root'] ?? storage_path('app/private'), 'throw' => true],
            default => ['driver' => 's3', 'throw' => true] + $merged,
        };
    }

    /** Register (or refresh) the profile's disk and return its runtime disk name. */
    public function register(StorageProfile $profile): string
    {
        $name = $this->diskName($profile);
        config(["filesystems.disks.{$name}" => $this->diskConfig($profile)]);
        $manager = app('filesystem');
        if (method_exists($manager, 'forgetDisk')) $manager->forgetDisk($name);
        return $name;
    }

    public function forModule(string $module): ?StorageProfile
    {
        return StorageProfile::where('active', true)->where('assigned_module', $module)->orderByDesc('id')->first();
    }

    public function byKey(string $key): ?StorageProfile
    {
        return StorageProfile::where('key', $key)->where('active', true)->first();
    }

    /**
     * Resolve where a new public upload should be stored.
     * @return array{0:string,1:?int} [disk name, storage_profile_id]
     */
    public function uploadTarget(bool $private): array
    {
        if ($private) return ['local', null];
        $profile = $this->forModule('media');
        if (!$profile) {
            $configured = (string)config('cms.media_profile', '');
            if ($configured !== '') $profile = $this->byKey($configured);
        }
        if ($profile) return [$this->register($profile), (int)$profile->id];
        return [(string)config('cms.media_disk', 'local'), null];
    }

    /** Presigned PUT URL for direct-to-storage upload (S3-family profiles only). */
    public function presignUpload(StorageProfile $profile, string $key, string $mime, int $minutes = 15): string
    {
        if ($profile->driver === 'local') {
            throw ValidationException::withMessages(['storage' => 'Profile local không hỗ trợ presigned upload.']);
        }
        $disk = Storage::disk($this->register($profile));
        if (!method_exists($disk, 'temporaryUploadUrl')) {
            throw ValidationException::withMessages(['storage' => 'Disk không hỗ trợ presigned upload.']);
        }
        return $disk->temporaryUploadUrl($key, now()->addMinutes(max(1, min($minutes, 60))), ['ContentType' => $mime]);
    }
}
