<?php
namespace App\Cms\Storage;
use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Str;

final class StorageConnectionTester
{
    /** Bounded put/read/delete probe using a random object; never touches application paths. */
    public function test(Filesystem $disk): bool
    {
        $path = 'connection-test/' . Str::uuid() . '.txt';
        $payload = 'cms-probe-' . Str::uuid();
        try {
            $disk->put($path, $payload);
            return $disk->get($path) === $payload;
        } catch (\Throwable) {
            return false;
        } finally {
            try { $disk->delete($path); } catch (\Throwable) { /* probe cleanup is best-effort */ }
        }
    }
}
