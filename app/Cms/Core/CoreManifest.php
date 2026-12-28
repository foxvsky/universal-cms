<?php

namespace App\Cms\Core;

use Illuminate\Support\Facades\File;
use RuntimeException;

final class CoreManifest
{
    private const MANIFEST = 'core-manifest.json';

    public function __construct(private readonly ?string $root = null) {}

    /** @return array<string, mixed> */
    public function generate(?string $coreVersion = null, ?string $commit = null): array
    {
        if (! app()->environment('local', 'testing')) {
            throw new RuntimeException('Core manifest generation is allowed only in local or testing mode.');
        }

        $root = $this->root();
        $protected = $this->defaultProtectedPaths();
        $this->validateProtectedPaths($protected);

        $checksums = [];
        foreach ($this->collectFiles($protected) as $relative) {
            $checksums[$relative] = hash_file('sha256', $root.'/'.$relative);
        }

        $manifest = [
            'schema_version' => 1,
            'core_version' => $coreVersion ?? (string) config('cms.version', '0.0.0-dev'),
            'release_commit' => $commit ?? $this->gitCommit(),
            'protected_paths' => $protected,
            'checksums' => $checksums,
        ];
        File::put($root.'/'.self::MANIFEST, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR)."\n");

        return $manifest;
    }

    /** @return array{modified:array,missing:array,unexpected:array,errors:array} */
    public function verify(): array
    {
        try {
            $manifest = $this->read();
            $expected = $manifest['checksums'] ?? null;
            $paths = $manifest['protected_paths'] ?? null;
            if (! is_array($expected) || ! is_array($paths)) {
                throw new RuntimeException('Manifest structure is invalid.');
            }
            $this->validateChecksums($expected);
            $this->validateProtectedPaths($paths);
        } catch (RuntimeException $error) {
            return ['modified' => [], 'missing' => [], 'unexpected' => [], 'errors' => [$error->getMessage()]];
        }

        $actualFiles = $this->collectFiles($paths);
        $missing = array_values(array_diff(array_keys($expected), $actualFiles));
        $unexpected = array_values(array_diff($actualFiles, array_keys($expected)));
        $modified = [];
        foreach (array_intersect(array_keys($expected), $actualFiles) as $relative) {
            if (! hash_equals((string) $expected[$relative], hash_file('sha256', $this->root().'/'.$relative))) {
                $modified[] = $relative;
            }
        }

        return ['modified' => $modified, 'missing' => $missing, 'unexpected' => $unexpected, 'errors' => []];
    }

    private function root(): string
    {
        $root = $this->root ?? base_path();
        if (! is_dir($root)) {
            throw new RuntimeException('Core root does not exist.');
        }

        return rtrim($root, DIRECTORY_SEPARATOR);
    }

    /** @return array<string, mixed> */
    private function read(): array
    {
        $path = $this->root().'/'.self::MANIFEST;
        if (! is_file($path)) {
            return [];
        }
        if (is_link($path)) {
            throw new RuntimeException('Manifest symlinks are not allowed.');
        }
        $manifest = json_decode((string) file_get_contents($path), true);
        if (! is_array($manifest)) {
            throw new RuntimeException('core-manifest.json is invalid JSON.');
        }

        return $manifest;
    }

    /** @param array<int, string> $protected */
    private function validateProtectedPaths(array $protected): void
    {
        foreach ($protected as $path) {
            if (! is_string($path) || $path === '' || str_starts_with($path, '/') || str_contains($path, '\\')
                || preg_match('~(^|/)\.\.?(/|$)|^[A-Za-z]:~', $path) === 1 || $path === self::MANIFEST) {
                throw new RuntimeException('Unsafe protected path.');
            }
            $this->assertNoSymlink($path);
        }
    }

    /** @param array<string, mixed> $checksums */
    private function validateChecksums(array $checksums): void
    {
        foreach ($checksums as $path => $hash) {
            if (! is_string($path) || ! is_string($hash) || preg_match('/^[a-f0-9]{64}$/D', $hash) !== 1
                || str_starts_with($path, '/') || str_contains($path, '\\')
                || preg_match('~(^|/)\.\.?(/|$)|^[A-Za-z]:~', $path) === 1 || $path === self::MANIFEST) {
                throw new RuntimeException('Unsafe checksum entry.');
            }
            $this->assertNoSymlink($path);
        }
    }

    private function assertNoSymlink(string $relative): void
    {
        $cursor = $this->root();
        foreach (explode('/', $relative) as $segment) {
            $cursor .= '/'.$segment;
            if (is_link($cursor)) {
                throw new RuntimeException('Symlinks are not allowed in protected paths.');
            }
        }
    }

    /** @param array<int, string> $protected @return array<int, string> */
    private function collectFiles(array $protected): array
    {
        $files = [];
        foreach ($protected as $path) {
            $absolute = $this->root().'/'.$path;
            if (is_file($absolute)) {
                $files[] = $path;

                continue;
            }
            if (! is_dir($absolute)) {
                continue;
            }
            foreach (File::allFiles($absolute, false) as $file) {
                $relative = str_replace($this->root().DIRECTORY_SEPARATOR, '', $file->getPathname());
                $relative = str_replace(DIRECTORY_SEPARATOR, '/', $relative);
                $this->assertNoSymlink($relative);
                if (! $this->excluded($relative)) {
                    $files[] = $relative;
                }
            }
        }

        $files = array_values(array_unique($files));
        sort($files);

        return $files;
    }

    private function excluded(string $relative): bool
    {
        return $relative === self::MANIFEST
            || str_starts_with($relative, 'vendor/')
            || str_starts_with($relative, 'node_modules/')
            || str_starts_with($relative, '.git/')
            || str_starts_with($relative, '.agents/')
            || str_starts_with($relative, '.codex/')
            || str_starts_with($relative, 'storage/')
            || str_starts_with($relative, 'bootstrap/cache/')
            || str_starts_with($relative, 'public/build/')
            || preg_match('~(^|/)\.env(?:\.|$)|\.(?:log|sql)$~i', $relative) === 1;
    }

    /** @return array<int, string> */
    private function defaultProtectedPaths(): array
    {
        return [
            'app/Cms', 'app/Filament', 'app/Http', 'app/Jobs', 'app/Models', 'app/Policies', 'app/Providers',
            'database/migrations', 'resources/css', 'resources/js', 'resources/views/cms',
            'resources/views/filament', 'routes/web.php', 'routes/console.php', 'config/cms.php',
            'bootstrap/app.php', 'bootstrap/providers.php', 'composer.json', 'artisan', 'public/index.php', 'public/favicon.svg',
        ];
    }

    private function gitCommit(): string
    {
        $head = $this->root().'/.git/HEAD';
        if (! is_file($head)) {
            return 'unavailable';
        }
        $value = trim((string) file_get_contents($head));
        if (str_starts_with($value, 'ref: ')) {
            $ref = $this->root().'/.git/'.substr($value, 5);

            return is_file($ref) ? trim((string) file_get_contents($ref)) : 'unavailable';
        }

        return preg_match('/^[a-f0-9]{40}$/', $value) ? $value : 'unavailable';
    }
}
