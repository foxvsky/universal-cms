<?php
namespace App\Cms\Storage;
use App\Cms\Core\Audit;
use App\Models\{Media, MediaVariant, StorageProfile, User};
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

final class MediaMigrator
{
    public function __construct(private StorageProfileResolver $resolver) {}

    /**
     * Copy a media record (original + variants) to another profile.
     * Dry-run reports the plan; apply copies missing/mismatched objects, verifies
     * checksums, then atomically switches the record pointer. Already-copied
     * objects with matching checksums are skipped, so an interrupted run resumes.
     * On any failure the source pointer (and files) are retained.
     *
     * @return array{copied:string[],skipped:string[],bytes:int}
     */
    public function migrate(User $actor, Media $media, StorageProfile $target, bool $apply = false): array
    {
        abort_unless($actor->allows('media.write'), 403);
        abort_unless($target->active, 422);
        $sourceDisk = Storage::disk($media->disk);
        $targetDiskName = $this->resolver->register($target);
        $targetDisk = Storage::disk($targetDiskName);

        $items = [$media->path];
        foreach (MediaVariant::where('media_id', $media->id)->pluck('path') as $variantPath) $items[] = $variantPath;

        $copied = []; $skipped = []; $bytes = 0;
        foreach (array_unique($items) as $path) {
            abort_unless($sourceDisk->exists($path), 404);
            $sourceBytes = $sourceDisk->get($path);
            $hash = hash('sha256', $sourceBytes);
            if ($targetDisk->exists($path) && hash('sha256', (string)$targetDisk->get($path)) === $hash) {
                $skipped[] = $path;
                continue;
            }
            if ($apply) {
                $targetDisk->put($path, $sourceBytes);
                $written = (string)$targetDisk->get($path);
                if (hash('sha256', $written) !== $hash) {
                    throw ValidationException::withMessages(['storage' => 'Checksum đích không khớp; việc di chuyển đã dừng, nguồn được giữ nguyên.']);
                }
                $copied[] = $path;
                $bytes += strlen($sourceBytes);
            } else {
                $copied[] = $path;
                $bytes += strlen($sourceBytes);
            }
        }

        if ($apply) {
            $oldDiskName = $media->disk;
            $media->forceFill(['disk' => $targetDiskName, 'storage_profile_id' => $target->id])->save();
            if ($oldDiskName !== $targetDiskName) {
                foreach (array_unique($items) as $path) $sourceDisk->delete($path);
            }
            Audit::record('media.migrate', 'media', $media->id, $actor->id);
        }
        return ['copied' => $copied, 'skipped' => $skipped, 'bytes' => $bytes];
    }
}
