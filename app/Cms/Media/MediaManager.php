<?php

namespace App\Cms\Media;

use App\Cms\Core\Audit;
use App\Cms\Core\Security\ImageUploadSecurity;
use App\Jobs\GenerateThumbnail;
use App\Models\{Content, Media, MediaFolder, MediaPreset, MediaUsage, MediaVariant, User};
use Illuminate\Support\Facades\{Storage, RateLimiter, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class MediaManager
{
    public function __construct(private ImageUploadSecurity $security) {}

    /** Validate + normalize a staged upload owned by $user; always consumes the staged file. */
    private function prepareStaged(User $user, string $staged): array
    {
        // Generated staged name, one extension, actor-bound directory; no original path.
        if (!preg_match('~^staged/'.(int)$user->id.'/[a-zA-Z0-9_-]{1,120}\\.(jpg|jpeg|png|webp)$~Di', $staged, $match)) {
            Audit::record('security.upload_rejected', 'media', 'invalid_path', $user->id);
            throw ValidationException::withMessages(['upload'=>'File không hợp lệ.']);
        }
        $local = Storage::disk('local');
        $root = realpath($local->path('staged/'.$user->id));
        $file = $local->path($staged);
        $actual = realpath($file);
        if (!$root || !$actual || !is_file($actual) || is_link($file)
            || $actual !== $root.DIRECTORY_SEPARATOR.basename($file)
            || $root !== realpath($local->path('')).DIRECTORY_SEPARATOR.'staged'.DIRECTORY_SEPARATOR.$user->id) {
            Audit::record('security.upload_rejected', 'media', 'invalid_path', $user->id);
            throw ValidationException::withMessages(['upload'=>'File không hợp lệ.']);
        }
        try {
            $bytes = $this->security->readBounded($local->readStream($staged));
            return $this->security->normalize($bytes, $match[1], $actual);
        } catch (ValidationException $e) {
            Audit::record('security.upload_rejected', 'media', 'invalid_content', $user->id);
            throw $e;
        } finally {
            $local->delete($staged);
        }
    }

    private function authorizeUpload(User $user): void
    {
        abort_unless($user->allows('media.write'), 403);
        $key = 'cms-upload:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($key, config('security.uploads.attempts_per_minute')), 429);
        RateLimiter::hit($key, 60);
    }

    private function dispatchThumbnails(Media $media): void
    {
        if (!$media->is_private) foreach (MediaPreset::where('auto', true)->get() as $preset) GenerateThumbnail::dispatch($media->id,$preset->id,$media->sha256,(int)($preset->version ?? 1))->afterCommit();
    }

    public function ingest(User $user, string $staged, string $name, ?string $alt, bool $private = false, ?int $folderId = null, ?string $caption = null, ?string $title = null): Media
    {
        $this->authorizeUpload($user);
        Validator::make(['name'=>$name,'alt'=>$alt,'caption'=>$caption,'title'=>$title], ['name'=>'required|string|max:200','alt'=>'nullable|string|max:250','caption'=>'nullable|string|max:500','title'=>'nullable|string|max:200'])->validate();
        if ($folderId !== null) {
            $folder = MediaFolder::whereKey($folderId)->first();
            if (!$folder || !$this->folderVisibleTo($user, $folder)) {
                throw ValidationException::withMessages(['folder_id'=>'Thư mục không tồn tại.']);
            }
        }

        $prepared = $this->prepareStaged($user, $staged);
        $output = $prepared['bytes'];
        $sha256 = hash('sha256', $output);

        // Checksum duplicate detection: reuse the existing record instead of storing twice.
        $duplicate = Media::where('sha256', $sha256)
            ->where('is_private', $private)
            ->when($private, fn($q) => $q->where('owner_id', $user->id))
            ->whereNull('deleted_at')
            ->first();
        if ($duplicate) {
            Audit::record('media.duplicate_reused', 'media', $duplicate->id, $user->id);
            return $duplicate;
        }

        $this->assertQuota($user, strlen($output));
        [$disk, $storageProfileId] = app(\App\Cms\Storage\StorageProfileResolver::class)->uploadTarget($private);
        abort_unless(\App\Cms\Storage\StorageProfileResolver::isAllowedDisk($disk), 500);
        $uuid = (string) Str::uuid();
        $path = ($private ? 'private-media' : 'media')."/{$uuid}/v1/original.".$prepared['extension'];
        Storage::disk($disk)->put($path, $output, ['visibility'=>'private','ContentType'=>$prepared['mime']]);
        try {
            $media = Media::create(['uuid'=>$uuid,'name'=>$name,'alt'=>$alt,'title'=>$title,'caption'=>$caption,'folder_id'=>$folderId,'disk'=>$disk,'path'=>$path,'mime'=>$prepared['mime'],
                'width'=>$prepared['width'],'height'=>$prepared['height'],'size'=>strlen($output),'sha256'=>$sha256,'is_private'=>$private,'owner_id'=>$user->id,'version'=>1,'status'=>'active','storage_profile_id'=>$storageProfileId]);
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($path);
            throw $e;
        }
        Audit::record('media.upload','media',$media->id,$user->id);
        $this->dispatchThumbnails($media);
        return $media;
    }

    /** Replace the file behind an existing media record: same ID/uuid, version advances, consumers keep referencing the ID. */
    public function replace(User $user, Media $media, string $staged, ?string $alt = null): Media
    {
        $this->authorizeUpload($user);
        abort_if($media->is_private && $user->role !== 'super_admin' && (int)$media->owner_id !== (int)$user->id, 403);
        abort_unless(\App\Cms\Storage\StorageProfileResolver::isAllowedDisk($media->disk), 500);
        Validator::make(['alt'=>$alt], ['alt'=>'nullable|string|max:250'])->validate();

        $prepared = $this->prepareStaged($user, $staged);
        $output = $prepared['bytes'];
        $this->assertQuota(User::find($media->owner_id) ?? $user, strlen($output), $media);
        $version = ((int)$media->version) + 1;
        $prefix = $media->is_private ? 'private-media' : 'media';
        $path = "{$prefix}/{$media->uuid}/v{$version}/original.".$prepared['extension'];
        $disk = Storage::disk($media->disk);
        $disk->put($path, $output, ['visibility'=>'private','ContentType'=>$prepared['mime']]);

        $oldPath = $media->path;
        $media->forceFill([
            'path'=>$path,'mime'=>$prepared['mime'],'width'=>$prepared['width'],'height'=>$prepared['height'],
            'size'=>strlen($output),'sha256'=>hash('sha256',$output),'version'=>$version,
            'status'=>'active','deleted_at'=>null,
        ] + ($alt !== null ? ['alt'=>$alt] : []));
        $media->save();

        if ($oldPath !== $path) $disk->delete($oldPath);
        foreach (MediaVariant::where('media_id', $media->id)->get() as $variant) {
            $disk->delete($variant->path);
            $variant->delete();
        }
        Audit::record('media.replace', 'media', $media->id, $user->id);
        app(\App\Cms\Storage\CdnInvalidator::class)->queue($media->fresh(), [$oldPath, $path]);
        $this->dispatchThumbnails($media);
        return $media->fresh();
    }

    /**
     * Batch-ingest staged files. Each file is independent: valid files are stored,
     * invalid ones are reported per-file instead of aborting the batch.
     * Names are derived from the staged basename (user-editable metadata afterwards);
     * storage keys are always generated server-side.
     */
    public function ingestMany(User $user, array $stagedList, ?int $folderId = null, bool $private = false, ?string $alt = null, array $displayNames = []): array
    {
        $stagedList = array_values(array_filter($stagedList, fn($v) => is_string($v) && $v !== ''));
        if (count($stagedList) > 20) {
            throw ValidationException::withMessages(['upload'=>'Tối đa 20 file mỗi lần tải lên.']);
        }
        if ($folderId !== null) {
            $folder = MediaFolder::whereKey($folderId)->first();
            if (!$folder || !$this->folderVisibleTo($user, $folder)) {
                throw ValidationException::withMessages(['folder_id'=>'Thư mục không tồn tại.']);
            }
        }
        $local = Storage::disk('local');
        $results = [];
        $created = [];
        foreach ($stagedList as $staged) {
            $displayName = $this->sanitizeDisplayName((string)($displayNames[$staged] ?? basename($staged)));
            $effectiveStaged = $staged;
            try {
                // Rename unsafe staged basenames (spaces/diacritics/traversal) to a generated safe name;
                // the original filename survives only as editable display metadata.
                if (!preg_match('~^staged/'.(int)$user->id.'/[a-zA-Z0-9_-]{1,120}\.(jpg|jpeg|png|webp)$~Di', $staged)) {
                    $ext = strtolower(pathinfo($staged, PATHINFO_EXTENSION));
                    if (!in_array($ext, ['jpg','jpeg','png','webp'], true)) $ext = 'png';
                    $safeName = 'batch-' . Str::uuid() . '.' . $ext;
                    $effectiveStaged = 'staged/' . $user->id . '/' . $safeName;
                    if ($local->exists($staged)) $local->move($staged, $effectiveStaged);
                }
                $media = $this->ingest($user, $effectiveStaged, $displayName, $alt, $private, $folderId);
                $results[] = ['staged'=>$staged,'name'=>$displayName,'ok'=>true,'media_id'=>$media->id,'error'=>null];
                $created[] = $media->id;
            } catch (\Throwable $e) {
                // Failed staged files are always removed so they can never be retried as valid uploads.
                try {
                    if ($local->exists($effectiveStaged)) $local->delete($effectiveStaged);
                    if ($effectiveStaged !== $staged && $local->exists($staged)) $local->delete($staged);
                } catch (\Throwable) { /* best-effort cleanup */ }
                $results[] = ['staged'=>$staged,'name'=>$displayName,'ok'=>false,'media_id'=>null,'error'=>'File không hợp lệ hoặc bị từ chối.'];
            }
        }
        Audit::record('media.batch_upload', 'media', implode(',', $created), $user->id);
        return ['results'=>$results,'created'=>$created,'failed'=>count($results)-count($created)];
    }

    private function sanitizeDisplayName(string $name): string
    {
        $name = str_replace(["\0"], '', basename(trim(urldecode($name))));
        $name = preg_replace('/[\x00-\x1F\x7F]/u', '', $name) ?? '';
        $name = trim($name);
        return $name === '' ? 'upload' : mb_substr($name, 0, 200);
    }

    /** A folder is visible to its owner, to super admins, or when unowned (legacy/shared). */
    public function folderVisibleTo(User $user, MediaFolder $folder): bool
    {
        return $user->role === 'super_admin' || $folder->owner_id === null || (int)$folder->owner_id === (int)$user->id;
    }

    /** Paginated picker search (popup grid). */
    public function searchForPickerPaginated(User $user, ?string $search = null, ?int $folderId = null, int $page = 1, int $perPage = 24, bool $publicOnly = false): \Illuminate\Pagination\LengthAwarePaginator
    {
        abort_unless($user->allows('media.read'), 403);
        $perPage = max(1, min($perPage, 48));
        $query = Media::query()->whereNull('deleted_at')
            ->where(fn($q) => $publicOnly ? $q->where('is_private', false) : $q->where('is_private', false)->orWhere('owner_id', $user->id));
        if ($folderId !== null) $query->where('folder_id', $folderId);
        if ($search !== null && trim($search) !== '') {
            $like = '%'.addcslashes(mb_substr(trim($search), 0, 100), '%_\\').'%';
            $query->where(fn($q) => $q->where('name', 'like', $like)->orWhere('title', 'like', $like)->orWhere('caption', 'like', $like));
        }
        return $query->with('folder')->orderBy('name')->orderBy('id')->paginate($perPage, ['*'], 'page', max(1, $page));
    }

    /** Search media for editor pickers: public media plus the actor's own, optionally scoped to a folder. */
    public function searchForPicker(User $user, ?string $search = null, ?int $folderId = null, int $limit = 50): \Illuminate\Support\Collection
    {
        abort_unless($user->allows('media.read'), 403);
        $limit = max(1, min($limit, 100));
        $query = Media::query()->whereNull('deleted_at')
            ->where(fn($q) => $q->where('is_private', false)->orWhere('owner_id', $user->id));
        if ($folderId !== null) $query->where('folder_id', $folderId);
        if ($search !== null && trim($search) !== '') {
            $like = '%'.addcslashes(mb_substr(trim($search), 0, 100), '%_\\').'%';
            $query->where(fn($q) => $q->where('name', 'like', $like)->orWhere('title', 'like', $like)->orWhere('caption', 'like', $like));
        }
        return $query->with('folder')->orderBy('name')->limit($limit)->get();
    }

    /** MIME types this library can store; anything else reports the missing capability. */
    public function supportsMime(string $mime): bool
    {
        return isset(ImageUploadSecurity::EXTENSIONS[strtolower($mime)]);
    }

    /**
     * Apply rotate/flip/crop operations, producing a new version (same ID/uuid).
     * A focal-only request updates focal_x/focal_y metadata without a new version.
     */
    public function transform(User $user, Media $media, array $ops): Media
    {
        abort_unless($user->allows('media.write'), 403);
        abort_if($media->is_private && $user->role !== 'super_admin' && (int)$media->owner_id !== (int)$user->id, 403);
        Validator::make($ops, [
            'rotate' => 'nullable|integer|in:90,180,270',
            'flip_h' => 'nullable|boolean',
            'flip_v' => 'nullable|boolean',
            'crop' => 'nullable|array',
            'crop.x' => 'required_with:crop|integer|min:0',
            'crop.y' => 'required_with:crop|integer|min:0',
            'crop.w' => 'required_with:crop|integer|min:1',
            'crop.h' => 'required_with:crop|integer|min:1',
            'focal_x' => 'nullable|integer|min:0|max:1000',
            'focal_y' => 'nullable|integer|min:0|max:1000',
        ])->validate();

        $hasPixels = isset($ops['rotate']) || !empty($ops['flip_h']) || !empty($ops['flip_v']) || isset($ops['crop']);
        $updates = [];
        if (isset($ops['focal_x'])) $updates['focal_x'] = (int)$ops['focal_x'];
        if (isset($ops['focal_y'])) $updates['focal_y'] = (int)$ops['focal_y'];
        if (!$hasPixels) {
            $media->forceFill($updates)->save();
            Audit::record('media.focal_update', 'media', $media->id, $user->id);
            return $media->fresh();
        }

        abort_unless(\App\Cms\Storage\StorageProfileResolver::isAllowedDisk($media->disk), 500);
        $disk = Storage::disk($media->disk);
        abort_unless($disk->exists($media->path), 404);
        [$image, $mime] = $this->security->decode($this->security->readBounded($disk->readStream($media->path)), pathinfo($media->path, PATHINFO_EXTENSION));
        try {
            if (isset($ops['crop'])) {
                $c = $ops['crop'];
                if ($c['x'] + $c['w'] > imagesx($image) || $c['y'] + $c['h'] > imagesy($image)) {
                    throw ValidationException::withMessages(['crop' => 'Vùng cắt vượt quá ảnh.']);
                }
                $cropped = imagecrop($image, ['x' => (int)$c['x'], 'y' => (int)$c['y'], 'width' => (int)$c['w'], 'height' => (int)$c['h']]);
                if (!$cropped) throw ValidationException::withMessages(['crop' => 'Không cắt được ảnh.']);
                imagedestroy($image); $image = $cropped;
            }
            if (!empty($ops['flip_h']) && !imageflip($image, IMG_FLIP_HORIZONTAL)) throw new \RuntimeException('Flip failed');
            if (!empty($ops['flip_v']) && !imageflip($image, IMG_FLIP_VERTICAL)) throw new \RuntimeException('Flip failed');
            if (isset($ops['rotate'])) {
                $rotated = imagerotate($image, -((int)$ops['rotate']), 0);
                if (!$rotated) throw new \RuntimeException('Rotate failed');
                imagedestroy($image); $image = $rotated;
            }
            ob_start();
            try {
                $ok = match($mime) {
                    'image/jpeg' => imagejpeg($image, null, 92),
                    'image/png' => imagepng($image, null, 6),
                    'image/webp' => function_exists('imagewebp') ? imagewebp($image, null, 92) : imagepng($image),
                    default => false,
                };
                $output = ob_get_contents();
            } finally { ob_end_clean(); }
            if (!$ok || !is_string($output) || $output === '' || strlen($output) > config('security.uploads.max_bytes')) {
                throw ValidationException::withMessages(['transform' => 'Ảnh sau xử lý không hợp lệ.']);
            }
            $width = imagesx($image); $height = imagesy($image);
            $extension = ImageUploadSecurity::EXTENSIONS[$mime][0];
            if ($mime === 'image/webp' && !function_exists('imagewebp')) { $mime = 'image/png'; $extension = 'png'; }
        } finally { imagedestroy($image); }

        $version = ((int)$media->version) + 1;
        $prefix = $media->is_private ? 'private-media' : 'media';
        $path = "{$prefix}/{$media->uuid}/v{$version}/original.{$extension}";
        $disk->put($path, $output, ['visibility' => 'private', 'ContentType' => $mime]);
        $oldPath = $media->path;
        $media->forceFill(['path' => $path, 'mime' => $mime, 'width' => $width, 'height' => $height, 'size' => strlen($output), 'sha256' => hash('sha256', $output), 'version' => $version] + $updates);
        $media->save();
        if ($oldPath !== $path) $disk->delete($oldPath);
        foreach (MediaVariant::where('media_id', $media->id)->get() as $variant) { $disk->delete($variant->path); $variant->delete(); }
        Audit::record('media.transform', 'media', $media->id, $user->id);
        app(\App\Cms\Storage\CdnInvalidator::class)->queue($media->fresh(), [$oldPath, $path]);
        $this->dispatchThumbnails($media);
        return $media->fresh();
    }

    /** Validate a remote URL against SSRF: scheme, credentials, port, and resolved IPs. */
    public function assertSafeRemoteUrl(string $url): void
    {
        $parts = parse_url($url);
        $reject = fn() => throw ValidationException::withMessages(['url' => 'URL không an toàn hoặc không được phép.']);
        if ($parts === false || empty($parts['host'])) $reject();
        $scheme = strtolower((string)($parts['scheme'] ?? ''));
        if (!in_array($scheme, ['http', 'https'], true)) $reject();
        if (isset($parts['user']) || isset($parts['pass'])) $reject();
        $host = trim((string)$parts['host'], '[]');
        if (isset($parts['port']) && $parts['port'] !== ($scheme === 'https' ? 443 : 80)) $reject();
        $ips = [];
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            $ips = [$host];
        } else {
            $records = @dns_get_record($host, DNS_A + DNS_AAAA);
            if (is_array($records)) foreach ($records as $r) { if (!empty($r['ip'])) $ips[] = $r['ip']; if (!empty($r['ipv6'])) $ips[] = $r['ipv6']; }
            if (!$ips) { $byName = @gethostbynamel($host); if (is_array($byName)) $ips = $byName; }
        }
        if (!$ips) $reject();
        foreach ($ips as $ip) {
            if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                $long = ip2long($ip);
                $blocked = [[0x00000000, 8], [0x0A000000, 8], [0x64400000, 10], [0x7F000000, 8], [0xA9FE0000, 16], [0xAC100000, 12], [0xC0A80000, 16], [0xE0000000, 4], [0xF0000000, 4]];
                foreach ($blocked as [$base, $bits]) {
                    $mask = $bits === 0 ? 0 : (0xFFFFFFFF << (32 - $bits)) & 0xFFFFFFFF;
                    if (($long & $mask) === ($base & $mask)) $reject();
                }
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) $reject();
            } elseif (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV6)) {
                $lower = strtolower($ip);
                if ($lower === '::1' || str_starts_with($lower, 'fe8') || str_starts_with($lower, 'fe9') || str_starts_with($lower, 'fea') || str_starts_with($lower, 'feb') || str_starts_with($lower, 'fc') || str_starts_with($lower, 'fd') || str_starts_with($lower, 'ff') || $lower === '::') $reject();
                if (filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE) === false) $reject();
            } else {
                $reject();
            }
        }
    }

    /** Import an image from a remote URL through the SSRF-safe flow into the normal ingest pipeline. */
    public function importFromUrl(User $user, string $url, ?int $folderId = null, ?string $alt = null): Media
    {
        abort_unless($user->allows('media.write'), 403);
        $this->assertSafeRemoteUrl($url);
        $maxBytes = (int)config('security.uploads.max_bytes');
        $current = $url;
        $response = null;
        for ($hop = 0; $hop <= 3; $hop++) {
            $response = \Illuminate\Support\Facades\Http::timeout(10)->accept('image/*')
                ->withOptions(['allow_redirects' => false, 'verify' => true])
                ->get($current);
            if ($response->successful()) break;
            if ($response->redirect() && $hop < 3) {
                $location = (string)$response->header('Location');
                if ($location === '') throw ValidationException::withMessages(['url' => 'URL chuyển hướng không hợp lệ.']);
                if (str_starts_with($location, '/')) {
                    $p = parse_url($url);
                    $location = ($p['scheme'] ?? 'https') . '://' . $p['host'] . $location;
                }
                $current = $location;
                $this->assertSafeRemoteUrl($current);
                continue;
            }
            throw ValidationException::withMessages(['url' => 'Không tải được URL (HTTP ' . $response->status() . ').']);
        }
        if (!$response || !$response->successful()) throw ValidationException::withMessages(['url' => 'Không tải được URL.']);
        $declared = (int)$response->header('Content-Length', '0');
        if ($declared > $maxBytes) throw ValidationException::withMessages(['url' => 'File vượt quá giới hạn kích thước.']);
        $body = (string)$response->body();
        if ($body === '' || strlen($body) > $maxBytes) throw ValidationException::withMessages(['url' => 'File vượt quá giới hạn kích thước.']);
        $mime = strtolower(trim((string)($response->header('Content-Type') ?? '')));
        $mime = strtolower(explode(';', $mime)[0]);
        if (!isset(ImageUploadSecurity::EXTENSIONS[$mime])) throw ValidationException::withMessages(['url' => 'URL không trả về ảnh JPG/PNG/WebP.']);
        $extension = ImageUploadSecurity::EXTENSIONS[$mime][0];

        $local = Storage::disk('local');
        $dir = 'staged/' . $user->id;
        if (!$local->exists($dir)) $local->makeDirectory($dir);
        $staged = $dir . '/import-' . Str::uuid() . '.' . $extension;
        $local->put($staged, $body);
        $name = basename((string)(parse_url($url, PHP_URL_PATH) ?? ''));
        $name = $name !== '' ? mb_substr(urldecode($name), 0, 200) : 'imported.' . $extension;
        try {
            return $this->ingest($user, $staged, $name, $alt, false, $folderId);
        } catch (\Throwable $e) {
            $local->delete($staged);
            throw $e;
        }
    }

    private function assertQuota(User $user, int $additionalBytes, ?Media $replacing = null): void
    {
        $quota = (int)config('security.uploads.max_bytes_per_user', 0);
        if ($quota <= 0) return;
        $total = (int)Media::where('owner_id', $user->id)->whereNull('deleted_at')->sum('size');
        if ($replacing) $total -= (int)$replacing->size;
        if ($total + $additionalBytes > $quota) {
            throw ValidationException::withMessages(['upload' => 'Vượt quá dung lượng thư viện được phép cho tài khoản.']);
        }
    }

    public function registerUsage(Media $media, string $ownerAlias, int $ownerId, string $role = 'representative', ?int $revisionId = null, int $sortOrder = 0): MediaUsage
    {
        return MediaUsage::updateOrCreate(
            ['media_id' => $media->id, 'owner_alias' => $ownerAlias, 'owner_id' => $ownerId, 'revision_id' => $revisionId, 'role' => $role],
            ['sort_order' => $sortOrder]
        );
    }

    public function unregisterUsage(Media $media, string $ownerAlias, int $ownerId, string $role = 'representative', ?int $revisionId = null): void
    {
        MediaUsage::where(['media_id' => $media->id, 'owner_alias' => $ownerAlias, 'owner_id' => $ownerId, 'revision_id' => $revisionId, 'role' => $role])->delete();
    }

    /** True when any content/usage still references this media (blocks trash and purge). */
    public function isInUse(Media $media): bool
    {
        if (MediaUsage::where('media_id', $media->id)->exists()) return true;
        return Content::where('featured_media_id', $media->id)
            ->orWhere('hero_media_id', $media->id)
            ->orWhere('hero_mobile_media_id', $media->id)
            ->orWhereJsonContains('gallery', $media->id)
            ->exists();
    }

    public function trash(User $user, Media $media): Media
    {
        abort_unless($user->allows('media.write'), 403);
        abort_if($media->is_private && $user->role !== 'super_admin' && (int)$media->owner_id !== (int)$user->id, 403);
        if ($this->isInUse($media)) {
            throw ValidationException::withMessages(['media' => 'Media đang được sử dụng, không thể chuyển vào thùng rác.']);
        }
        $media->forceFill(['deleted_at' => now(), 'status' => 'trashed'])->save();
        Audit::record('media.trash', 'media', $media->id, $user->id);
        return $media->fresh();
    }

    public function restore(User $user, Media $media): Media
    {
        abort_unless($user->allows('media.write'), 403);
        abort_if($media->is_private && $user->role !== 'super_admin' && (int)$media->owner_id !== (int)$user->id, 403);
        $media->forceFill(['deleted_at' => null, 'status' => 'active'])->save();
        Audit::record('media.restore', 'media', $media->id, $user->id);
        return $media->fresh();
    }

    /** Permanently delete a trashed, unused media after the 7-day grace period. */
    public function purge(User $user, Media $media): void
    {
        abort_unless($user->role === 'super_admin', 403);
        if (!$media->deleted_at) throw ValidationException::withMessages(['media' => 'Chỉ xóa vĩnh viễn media đã ở thùng rác.']);
        if ($media->deleted_at->gt(now()->subDays(7))) throw ValidationException::withMessages(['media' => 'Media còn trong thời gian giữ 7 ngày trước khi xóa vĩnh viễn.']);
        if ($this->isInUse($media)) throw ValidationException::withMessages(['media' => 'Media đang được sử dụng, không thể xóa vĩnh viễn.']);
        $disk = Storage::disk($media->disk);
        $disk->delete($media->path);
        foreach (MediaVariant::where('media_id', $media->id)->get() as $variant) { $disk->delete($variant->path); $variant->delete(); }
        $uuid = $media->uuid;
        $media->delete();
        Audit::record('media.purge', 'media', $uuid, $user->id);
    }

    /** Delete an empty folder; non-empty folders (children or media) are refused. */
    public function deleteFolder(User $user, MediaFolder $folder): void
    {
        abort_unless($user->allows('media.write'), 403);
        abort_unless($this->folderVisibleTo($user, $folder), 403);
        if ($folder->children()->exists() || $folder->media()->exists()) {
            throw ValidationException::withMessages(['folder' => 'Thư mục không trống, không thể xóa.']);
        }
        $folder->delete();
        Audit::record('media.folder_delete', 'media_folder', $folder->id, $user->id);
    }

    /** Trash many media records; in-use or unauthorized items are skipped individually. */
    public function trashMany(User $user, array $mediaIds): array
    {
        $trashed = 0; $skipped = 0;
        foreach (array_unique(array_map('intval', $mediaIds)) as $id) {
            $media = Media::whereKey($id)->whereNull('deleted_at')->first();
            if (!$media) { $skipped++; continue; }
            try {
                $this->trash($user, $media);
                $trashed++;
            } catch (\Throwable) {
                $skipped++;
            }
        }
        return ['trashed' => $trashed, 'skipped' => $skipped];
    }

    public function createFolder(User $user, string $name, ?int $parentId = null): MediaFolder
    {
        abort_unless($user->allows('media.write'), 403);
        Validator::make(['name'=>$name], ['name'=>'required|string|max:120'])->validate();
        if ($parentId !== null) {
            $parent = MediaFolder::whereKey($parentId)->first();
            if (!$parent || !$this->folderVisibleTo($user, $parent)) {
                throw ValidationException::withMessages(['parent_id'=>'Thư mục cha không tồn tại.']);
            }
        }
        $folder = MediaFolder::create(['parent_id'=>$parentId,'name'=>$name,'sort_order'=>0,'owner_id'=>$user->id]);
        Audit::record('media.folder_create', 'media_folder', $folder->id, $user->id);
        return $folder;
    }

    public function moveFolder(User $user, MediaFolder $folder, ?int $newParentId): MediaFolder
    {
        abort_unless($user->allows('media.write'), 403);
        abort_unless($this->folderVisibleTo($user, $folder), 403);
        if ($newParentId !== null) {
            $parent = MediaFolder::whereKey($newParentId)->first();
            if (!$parent || !$this->folderVisibleTo($user, $parent)) {
                throw ValidationException::withMessages(['parent_id'=>'Thư mục cha không tồn tại.']);
            }
            if (MediaFolder::wouldCycle($folder->id, $newParentId)) {
                throw ValidationException::withMessages(['parent_id'=>'Không thể tạo vòng lặp thư mục.']);
            }
            $newParent = MediaFolder::find($newParentId);
            if ($newParent->depth() + 1 > 10) {
                throw ValidationException::withMessages(['parent_id'=>'Vượt quá độ sâu thư mục tối đa.']);
            }
        }
        $folder->forceFill(['parent_id'=>$newParentId])->save();
        Audit::record('media.folder_move', 'media_folder', $folder->id, $user->id);
        return $folder->fresh();
    }
}
