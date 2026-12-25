<?php

namespace App\Cms\Media;

use App\Cms\Core\Audit;
use App\Cms\Core\Security\ImageUploadSecurity;
use App\Jobs\GenerateThumbnail;
use App\Models\{Media, User, MediaPreset};
use Illuminate\Support\Facades\{Storage, RateLimiter, Validator};
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class MediaManager
{
    public function __construct(private ImageUploadSecurity $security) {}

    public function ingest(User $user, string $staged, string $name, ?string $alt, bool $private = false): Media
    {
        abort_unless($user->allows('media.write'), 403);
        $key = 'cms-upload:'.$user->id;
        abort_if(RateLimiter::tooManyAttempts($key, config('security.uploads.attempts_per_minute')), 429);
        RateLimiter::hit($key, 60);
        Validator::make(compact('name','alt'), ['name'=>'required|string|max:200','alt'=>'nullable|string|max:250'])->validate();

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
            $prepared = $this->security->normalize($bytes, $match[1], $actual);
        } catch (ValidationException $e) {
            Audit::record('security.upload_rejected', 'media', 'invalid_content', $user->id);
            throw $e;
        } finally {
            $local->delete($staged);
        }

        $disk = $private ? 'local' : config('cms.media_disk');
        abort_unless(in_array($disk, ['local','s3'], true), 500);
        $uuid = (string) Str::uuid();
        $path = ($private ? 'private-media' : 'media')."/{$uuid}/v1/original.".$prepared['extension'];
        $output = $prepared['bytes'];
        Storage::disk($disk)->put($path, $output, ['visibility'=>'private','ContentType'=>$prepared['mime']]);
        try {
            $media = Media::create(['uuid'=>$uuid,'name'=>$name,'alt'=>$alt,'disk'=>$disk,'path'=>$path,'mime'=>$prepared['mime'],
                'width'=>$prepared['width'],'height'=>$prepared['height'],'size'=>strlen($output),'sha256'=>hash('sha256',$output),'is_private'=>$private,'owner_id'=>$user->id]);
        } catch (\Throwable $e) {
            Storage::disk($disk)->delete($path);
            throw $e;
        }
        Audit::record('media.upload','media',$media->id,$user->id);
        if (!$private) foreach (MediaPreset::all() as $preset) GenerateThumbnail::dispatch($media->id,$preset->id)->afterCommit();
        return $media;
    }
}
