<?php

namespace App\Cms\Routing;

use App\Cms\Core\Settings;
use App\Models\{Content, Term, UrlRoute};
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;

/** The single source of truth for public canonical paths and aliases. */
final class UrlRegistry
{
    private ?bool $hasTypedTargets = null;
    private const PATTERNS = [
        'post_archive' => '/tin-tuc',
        'post' => '/tin-tuc/{slug}',
        'product_archive' => '/san-pham',
        'product' => '/san-pham/{slug}',
        'page' => '/{slug}',
        'post_category' => '/chuyen-muc/{slug}',
        'product_category' => '/danh-muc-san-pham/{slug}',
        'tag' => '/tag/{slug}',
    ];

    private const ARCHIVES = ['post_archive' => 1, 'product_archive' => 2];

    public function normalize(string $path): string
    {
        $path = trim($path);
        if ($path === '/') return '/';
        $path = '/'.trim($path, '/');
        if (strlen($path) > 240 || !preg_match('~^/[a-z0-9][a-z0-9_-]*(/[a-z0-9][a-z0-9_-]*)*$~D', $path)) {
            throw ValidationException::withMessages(['path' => 'URL phải là đường dẫn chữ thường, số, gạch ngang; không chứa query hoặc ký tự đặc biệt.']);
        }
        $segments=explode('/',ltrim($path,'/'));
        $reservedSegment=$segments[0]==='en'?($segments[1]??null):$segments[0];
        if (in_array($reservedSegment, config('cms.reserved'), true)) {
            throw ValidationException::withMessages(['path' => 'URL dành riêng cho hệ thống.']);
        }
        return $path;
    }

    public function validatePattern(string $kind, string $pattern): string
    {
        $knownType=app(\App\Cms\Content\TypeRegistry::class)->exists($kind);
        if (!isset(self::PATTERNS[$kind]) && !$knownType) {
            throw ValidationException::withMessages(['pattern' => 'Loại URL không được hỗ trợ.']);
        }
        $allowed = in_array($kind, ['post_archive', 'product_archive'], true) ? [] : ['slug'];
        preg_match_all('/\{([^}]+)\}/', $pattern, $matches);
        foreach ($matches[1] as $token) {
            if (!in_array($token, $allowed, true)) {
                throw ValidationException::withMessages(['pattern' => 'Placeholder chỉ hỗ trợ {slug} cho loại URL này.']);
            }
        }
        if (count($matches[1]) !== count(array_unique($matches[1])) || ($allowed !== [] && !in_array('slug', $matches[1], true))) {
            throw ValidationException::withMessages(['pattern' => 'Mẫu URL phải có đúng một placeholder {slug}.']);
        }
        $sample = preg_replace('/\{slug\}/', 'sample-slug', $pattern);
        $normalized=$this->normalize($sample);
        if($normalized==='/en' || str_starts_with($normalized,'/en/'))throw ValidationException::withMessages(['pattern'=>'Prefix /en được thêm tự động theo locale.']);
        return $normalized;
    }

    public function canonicalPath(Content $content): string
    {
        if ($content->custom_path !== null && $content->custom_path !== '') {
            $custom=$this->normalize($content->custom_path);
            if($content->locale==='en' && !str_starts_with($custom,'/en/'))throw ValidationException::withMessages(['custom_path'=>'English URL must start /en/.']);
            if($content->locale!=='en' && ($custom==='/en'||str_starts_with($custom,'/en/')))throw ValidationException::withMessages(['custom_path'=>'/en reserved for English.']);
            return $custom;
        }
        $pattern = (string) Settings::get('url.'.$content->type, config('cms.patterns.'.$content->type, self::PATTERNS[$content->type] ?? '/{slug}'));
        $this->validatePattern((string) $content->type, $pattern);
        if ($content->type === 'page' && Settings::get('url.page_hierarchical', '0') === '1') {
            $pattern = $this->hierarchicalPagePattern($content, $pattern);
        }
        return $this->localePath($this->normalize(str_replace('{slug}', (string) $content->slug, $pattern)), (string) $content->locale);
    }

    public function reserve(Content $content, string $path): void
    {
        if (! $this->supportsTypedTargets()) {
            $path = $this->normalize($path);
            $existing=UrlRoute::query()->where('path',$path)->lockForUpdate()->first();
            if($existing && (int)$existing->content_id!==(int)$content->id)throw ValidationException::withMessages(['custom_path'=>'URL đã được sử dụng.']);
            $route=$existing??UrlRoute::query()->create(['path'=>$path,'content_id'=>$content->id,'canonical'=>false]);
            UrlRoute::query()->where('content_id',$content->id)->update(['canonical'=>false]);
            UrlRoute::query()->whereKey($route->id)->update(['canonical'=>true]);
            DB::table('canonical_urls')->updateOrInsert(['content_id'=>$content->id],['route_id'=>$route->id]);
            return;
        }
        $this->reserveTarget('content', (int) $content->id, (string) $content->locale, $path, $content->id);
    }

    public function reserveTarget(string $kind, int $id, string $locale, string $path, ?int $contentId = null): void
    {
        $path = $this->normalize($path);
        DB::transaction(function () use ($kind, $id, $locale, $path, $contentId): void {
            $existing = UrlRoute::query()->where('path', $path)->lockForUpdate()->first();
            if ($existing && ($existing->target_kind !== $kind || (int) $existing->target_id !== $id)) {
                throw ValidationException::withMessages(['path' => 'URL đã được sử dụng bởi một đích công khai khác.']);
            }
            $route = $existing ?? UrlRoute::query()->create([
                'path' => $path, 'content_id' => $contentId, 'target_kind' => $kind,
                'target_id' => $id, 'locale' => $locale, 'canonical' => false,
            ]);
            UrlRoute::query()->where('target_kind', $kind)->where('target_id', $id)->where('locale', $locale)->update(['canonical' => false]);
            UrlRoute::query()->whereKey($route->id)->update(['content_id' => $contentId, 'target_kind' => $kind, 'target_id' => $id, 'locale' => $locale, 'canonical' => true, 'redirect_path' => null]);
            UrlRoute::query()->where('target_kind',$kind)->where('target_id',$id)->where('locale',$locale)->where('canonical',false)->update(['redirect_path'=>$path,'status_code'=>301]);
            DB::table('canonical_urls')->updateOrInsert(
                ['target_kind' => $kind, 'target_id' => $id, 'locale' => $locale],
                ['content_id' => $contentId, 'route_id' => $route->id],
            );
        });
    }

    /** Assign the locale root as the only canonical URL for a published homepage. */
    public function assignHomepage(Content $content, string $locale): void
    {
        if ($content->type !== 'page' || (string) $content->locale !== $locale) {
            throw ValidationException::withMessages(['homepage' => 'Homepage phải là trang đã xuất bản cùng ngôn ngữ.']);
        }

        DB::transaction(function () use ($content, $locale): void {
            $published = \App\Models\PublishedContent::query()
                ->where('content_id', $content->id)->where('type', 'page')->first();
            if (! $published) {
                throw ValidationException::withMessages(['homepage' => 'Chỉ trang đã xuất bản mới có thể làm homepage.']);
            }

            $rootPath = $locale === 'en' ? '/en' : '/';
            $root = UrlRoute::query()->where('path', $rootPath)->lockForUpdate()->first();
            if ($root && ($root->target_kind ?? 'content') === 'content' && $root->target_id && (int) $root->target_id !== (int) $content->id) {
                $previous = Content::query()->find((int) $root->target_id);
                if ($previous && $previous->type === 'page' && \App\Models\PublishedContent::query()->where('content_id', $previous->id)->exists()) {
                    $previousPublished = \App\Models\PublishedContent::query()->where('content_id', $previous->id)->first();
                    if ($previousPublished) $this->reserveTarget('content', (int) $previous->id, $locale, $this->publishedPath($previous, $previousPublished), (int) $previous->id);
                }
            }

            $slugPath = $this->publishedPath($content, $published);
            if ($slugPath !== $rootPath) {
                $slug = UrlRoute::query()->where('path', $slugPath)->lockForUpdate()->first();
                if ($slug && (($slug->target_kind ?? 'content') !== 'content' || (int) $slug->target_id !== (int) $content->id)) {
                    throw ValidationException::withMessages(['homepage' => 'URL trang chủ đang được một nội dung khác sử dụng.']);
                }
                $slug ??= UrlRoute::query()->create([
                    'path' => $slugPath, 'content_id' => $content->id, 'target_kind' => 'content',
                    'target_id' => $content->id, 'locale' => $locale, 'canonical' => false,
                ]);
                UrlRoute::query()->whereKey($slug->id)->update([
                    'canonical' => false, 'redirect_path' => $rootPath, 'status_code' => 301,
                    'content_id' => $content->id, 'target_kind' => 'content', 'target_id' => $content->id, 'locale' => $locale,
                ]);
            }

            UrlRoute::query()->where('target_kind', 'content')->where('target_id', $content->id)
                ->where('locale', $locale)->where('canonical', false)
                ->update(['redirect_path' => $rootPath, 'status_code' => 301]);

            $root ??= UrlRoute::query()->create(['path' => $rootPath, 'content_id' => $content->id, 'target_kind' => 'content', 'target_id' => $content->id, 'locale' => $locale, 'canonical' => true]);
            UrlRoute::query()->where('target_kind', 'content')->where('target_id', $content->id)->where('locale', $locale)->where('canonical', true)->update(['canonical' => false]);
            UrlRoute::query()->whereKey($root->id)->update([
                'content_id' => $content->id, 'target_kind' => 'content', 'target_id' => $content->id,
                'locale' => $locale, 'canonical' => true, 'redirect_path' => null,
            ]);
            DB::table('canonical_urls')->updateOrInsert(
                ['target_kind' => 'content', 'target_id' => $content->id, 'locale' => $locale],
                ['content_id' => $content->id, 'route_id' => $root->id],
            );
        });
    }

    public function pathFor(int $id): ?string
    {
        if (! $this->supportsTypedTargets()) {
            return DB::table('canonical_urls')->join('url_registry','route_id','=','url_registry.id')->where('canonical_urls.content_id',$id)->value('url_registry.path');
        }
        $locale = (string) (\App\Models\PublishedContent::query()->where('content_id', $id)->value('locale')
            ?? Content::query()->whereKey($id)->value('locale') ?? 'vi');
        return $this->pathForTarget('content', $id, $locale);
    }

    public function pathForTarget(string $kind, int $id, string $locale = 'vi'): ?string
    {
        if (! $this->supportsTypedTargets()) return $kind==='content'?$this->pathFor($id):null;
        return DB::table('canonical_urls')->join('url_registry', 'route_id', '=', 'url_registry.id')
            ->where('canonical_urls.target_kind', $kind)->where('canonical_urls.target_id', $id)
            ->where('canonical_urls.locale', $locale)->where('url_registry.canonical', true)
            ->whereColumn('url_registry.target_kind', 'canonical_urls.target_kind')
            ->whereColumn('url_registry.target_id', 'canonical_urls.target_id')
            ->whereColumn('url_registry.locale', 'canonical_urls.locale')
            ->value('url_registry.path');
    }

    public function archivePath(string $type, string $locale = 'vi'): ?string
    {
        $kind = $type.'_archive';
        $id = self::ARCHIVES[$kind] ?? null;
        return $id ? $this->pathForTarget($kind, $id, $locale) : null;
    }

    public function homepagePath(string $locale = 'vi'): string
    {
        $contentId = DB::table('cms_homepages')->where('locale', $locale)->value('content_id');
        return $contentId ? ($this->pathForTarget('content', (int) $contentId, $locale) ?? ($locale === 'en' ? '/en' : '/')) : ($locale === 'en' ? '/en' : '/');
    }

    public function hasHomepageCanonicalRoute(string $locale = 'vi'): bool
    {
        $path = $locale === 'en' ? '/en' : '/';
        return UrlRoute::query()->where('path', $path)->where('target_kind', 'content')->where('locale', $locale)->where('canonical', true)->exists();
    }

    public function termPath(Term $term, string $locale = 'vi'): string
    {
        $kind = match ($term->taxonomy) {
            'post_category' => 'post_category',
            'product_category' => 'product_category',
            'post_tag', 'product_tag', 'tag' => 'tag',
            default => throw ValidationException::withMessages(['taxonomy' => 'Taxonomy chưa có route công khai.']),
        };
        $pattern = (string) Settings::get('url.'.$kind, self::PATTERNS[$kind]);
        $this->validatePattern($kind, $pattern);
        if (Settings::get('url.taxonomy_hierarchical', '0') === '1' && $term->parent_id) {
            $slugs = [];
            $cursor = $term;
            $seen = [];
            while ($cursor && !in_array((int) $cursor->id, $seen, true) && count($seen) < 20) {
                $seen[] = (int) $cursor->id;
                $slugs[] = $cursor->slug;
                $cursor = $cursor->parent;
            }
            $slug = implode('/', array_reverse($slugs));
        } else {
            $slug = (string) $term->slug;
        }
        return $this->localePath($this->normalize(str_replace('{slug}', $slug, $pattern)), $locale);
    }

    public function hierarchyChanged(string $kind, int $id, string $locale, string $newPath): void
    {
        $oldPath = $this->pathForTarget($kind, $id, $locale);
        $this->reserveTarget($kind, $id, $locale, $newPath, $kind === 'content' ? $id : null);
        if (!$oldPath || $oldPath === $newPath) return;
        UrlRoute::query()->where('path', $oldPath)->update(['canonical' => false, 'redirect_path' => $newPath, 'status_code' => 301]);
    }

    private function localePath(string $path, string $locale): string
    {
        if ($locale === 'en') return $path === '/en' || str_starts_with($path, '/en/') ? $path : '/en'.$path;
        if ($path === '/en' || str_starts_with($path, '/en/')) {
            throw ValidationException::withMessages(['path' => 'Prefix /en dành riêng cho English.']);
        }
        return $path;
    }

    private function supportsTypedTargets(): bool
    {
        return $this->hasTypedTargets ??= Schema::hasColumn('url_registry','target_kind') && Schema::hasColumn('canonical_urls','target_kind');
    }

    private function hierarchicalPagePattern(Content $content, string $pattern): string
    {
        $parentId = DB::table('pages')->where('content_id', $content->id)->value('parent_id');
        $slugs = [];
        $seen = [(int) $content->id];
        while ($parentId && count($seen) < 20) {
            $parentId = (int) $parentId;
            if (in_array($parentId, $seen, true)) break;
            $seen[] = $parentId;
            $parent = Content::query()->find($parentId);
            if (!$parent) break;
            array_unshift($slugs, $parent->slug);
            $parentId = DB::table('pages')->where('content_id', $parent->id)->value('parent_id');
        }
        return str_replace('{slug}', implode('/', [...$slugs, '{slug}']), $pattern);
    }

    private function publishedPath(Content $content, \App\Models\PublishedContent $published): string
    {
        $snapshot = (array) $published->snapshot;
        $record = clone $content;
        $record->slug = (string) ($snapshot['slug'] ?? $content->slug);
        $record->custom_path = $snapshot['custom_path'] ?? null;
        $record->locale = (string) $published->locale;

        return $this->canonicalPath($record);
    }
}
