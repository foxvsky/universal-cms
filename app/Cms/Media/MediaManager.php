<?php

namespace App\Cms\Media;

use App\Cms\Core\Audit;
use App\Cms\Core\Security\ImageUploadSecurity;
use App\Jobs\GenerateThumbnail;
use App\Models\{Media, MediaFolder, MediaPreset, MediaVariant, User};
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
        if (!$media->is_private) foreach (MediaPreset::all() as $preset) GenerateThumbnail::dispatch($media->id,$preset->id)->afterCommit();
    }

    public function ingest(User $user, string $staged, string $name, ?string $alt, bool $private = false, ?int $folderId = null, ?string $caption = null, ?string $title = null): Media
    {
        $this->authorizeUpload($user);
        Validator::make(['name'=>$name,'alt'=>$alt,'caption'=>$caption,'title'=>$title], ['name'=>'required|string|max:200','alt'=>'nullable|string|max:250','caption'=>'nullable|string|max:500','title'=>'nullable|string|max:200'])->validate();
        if ($folderId !== null && !MediaFolder::whereKey($folderId)->exists()) {
            throw ValidationException::withMessages(['folder_id'=>'Thư mục không tồn tại.']);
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

        $disk = $private ? 'local' : config('cms.media_disk');
        abort_unless(in_array($disk, ['local','s3'], true), 500);
        $uuid = (string) Str::uuid();
        $path = ($private ? 'private-media' : 'media')."/{$uuid}/v1/original.".$prepared['extension'];
        Storage::disk($disk)->put($path, $output, ['visibility'=>'private','ContentType'=>$prepared['mime']]);
        try {
            $media = Media::create(['uuid'=>$uuid,'name'=>$name,'alt'=>$alt,'title'=>$title,'caption'=>$caption,'folder_id'=>$folderId,'disk'=>$disk,'path'=>$path,'mime'=>$prepared['mime'],
                'width'=>$prepared['width'],'height'=>$prepared['height'],'size'=>strlen($output),'sha256'=>$sha256,'is_private'=>$private,'owner_id'=>$user->id,'version'=>1,'status'=>'active']);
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
        abort_unless(in_array($media->disk, ['local','s3'], true), 500);
        Validator::make(['alt'=>$alt], ['alt'=>'nullable|string|max:250'])->validate();

        $prepared = $this->prepareStaged($user, $staged);
        $output = $prepared['bytes'];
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
        $this->dispatchThumbnails($media);
        return $media->fresh();
    }

    /**
     * Batch-ingest staged files. Each file is independent: valid files are stored,
     * invalid ones are reported per-file instead of aborting the batch.
     * Names are derived from the staged basename (user-editable metadata afterwards);
     * storage keys are always generated server-side.
     */
    public function ingestMany(User $user, array $stagedList, ?int $folderId = null, bool $private = false, ?string $alt = null): array
    {
        $stagedList = array_values(array_filter($stagedList, fn($v) => is_string($v) && $v !== ''));
        if (count($stagedList) > 20) {
            throw ValidationException::withMessages(['upload'=>'Tối đa 20 file mỗi lần tải lên.']);
        }
        if ($folderId !== null && !MediaFolder::whereKey($folderId)->exists()) {
            throw ValidationException::withMessages(['folder_id'=>'Thư mục không tồn tại.']);
        }
        $results = [];
        $created = [];
        foreach ($stagedList as $staged) {
            $name = mb_substr(basename($staged), 0, 200);
            try {
                $media = $this->ingest($user, $staged, $name === '' ? 'upload' : $name, $alt, $private, $folderId);
                $results[] = ['staged'=>$staged,'ok'=>true,'media_id'=>$media->id,'error'=>null];
                $created[] = $media->id;
            } catch (\Throwable $e) {
                $results[] = ['staged'=>$staged,'ok'=>false,'media_id'=>null,'error'=>'File không hợp lệ hoặc bị từ chối.'];
            }
        }
        Audit::record('media.batch_upload', 'media', implode(',', $created), $user->id);
        return ['results'=>$results,'created'=>$created,'failed'=>count($results)-count($created)];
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

    public function createFolder(User $user, string $name, ?int $parentId = null): MediaFolder
    {
        abort_unless($user->allows('media.write'), 403);
        Validator::make(['name'=>$name], ['name'=>'required|string|max:120'])->validate();
        if ($parentId !== null && !MediaFolder::whereKey($parentId)->exists()) {
            throw ValidationException::withMessages(['parent_id'=>'Thư mục cha không tồn tại.']);
        }
        $folder = MediaFolder::create(['parent_id'=>$parentId,'name'=>$name,'sort_order'=>0]);
        Audit::record('media.folder_create', 'media_folder', $folder->id, $user->id);
        return $folder;
    }

    public function moveFolder(User $user, MediaFolder $folder, ?int $newParentId): MediaFolder
    {
        abort_unless($user->allows('media.write'), 403);
        if ($newParentId !== null) {
            if (!MediaFolder::whereKey($newParentId)->exists()) {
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
