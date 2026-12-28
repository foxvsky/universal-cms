<?php

namespace App\Cms\Routing;

use App\Cms\Content\TypeRegistry;
use App\Cms\Core\Settings;
use App\Models\Content;
use App\Models\PublishedContent;
use App\Models\Setting;
use App\Models\Term;
use App\Models\UrlRoute;
use Illuminate\Support\Facades\DB;

/** Plans canonical changes without touching stored routes until apply() is explicitly called. */
final class UrlPatternMigration
{
    private const PATTERN_KEYS = ['url.product', 'url.post', 'url.page', 'url.post_archive', 'url.product_archive', 'url.post_category', 'url.product_category', 'url.tag'];

    public function __construct(private readonly UrlRegistry $urls) {}

    /** @param array<string,string> $patterns @return array{changes:array<int,array{kind:string,id:int,locale:string,old:?string,new:string}>,aliases:array<int,array{kind:string,id:int,locale:string,path:string,redirect:string}>,collisions:array<int,string>} */
    public function dryRun(array $patterns): array
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('url_registry','target_kind') || !\Illuminate\Support\Facades\Schema::hasColumn('canonical_urls','target_kind')) {
            throw new \Symfony\Component\HttpKernel\Exception\HttpException(503,'Cần chạy migration URL registry trước khi lập kế hoạch đổi URL.');
        }
        $changes = [];
        $aliases = [];
        $homepageAssignments = DB::table('cms_homepages')->pluck('content_id', 'locale')->all();
        foreach ($patterns as $key => $pattern) {
            if (in_array($key, ['url.page_hierarchical', 'url.taxonomy_hierarchical'], true)) {
                Settings::validate(['key' => $key, 'value' => $pattern]);
                continue;
            }
            if (! in_array($key, self::PATTERN_KEYS, true)) {
                continue;
            }
            Settings::validate(['key' => $key, 'value' => $pattern]);
        }

        foreach (PublishedContent::query()->get() as $published) {
            $content = Content::query()->find($published->content_id);
            if (! $content) {
                continue;
            }
            $kind = (string) $content->type;
            $pattern = (string) ($patterns['url.'.$kind] ?? Settings::get('url.'.$kind, app(TypeRegistry::class)->pattern($kind) ?? '/{slug}'));
            $this->urls->validatePattern($kind, $pattern);
            $snapshot=(array)$published->snapshot;
            $slug = (string) ($snapshot['slug'] ?? $content->slug);
            if ($kind === 'page' && (string) ($patterns['url.page_hierarchical'] ?? Settings::get('url.page_hierarchical', '0')) === '1') {
                $slug = $this->pageSlugPath($content, $snapshot);
            }
            $patternPath = ($snapshot['custom_path'] ?? null) ?: str_replace('{slug}', $slug, $pattern);
            if ($published->locale === 'en' && ! str_starts_with($patternPath, '/en/')) {
                $patternPath = '/en'.$patternPath;
            }
            $patternPath = $this->urls->normalize($patternPath);
            $isHomepage = $kind === 'page' && (int) ($homepageAssignments[$published->locale] ?? 0) === (int) $content->id;
            if ($isHomepage) {
                $rootPath = $published->locale === 'en' ? '/en' : '/';
                $new = $rootPath;
                if ($patternPath !== $rootPath) $aliases[] = ['kind' => 'content', 'id' => (int) $content->id, 'locale' => (string) $published->locale, 'path' => $patternPath, 'redirect' => $rootPath];
                foreach (DB::table('url_registry')->where('target_kind', 'content')->where('target_id', $content->id)->where('locale', $published->locale)->where('path', '!=', $rootPath)->get(['path']) as $alias) {
                    $aliases[] = ['kind' => 'content', 'id' => (int) $content->id, 'locale' => (string) $published->locale, 'path' => (string) $alias->path, 'redirect' => $rootPath];
                }
            } else {
                $new = $patternPath;
            }
            $changes[] = $this->change('content', (int) $content->id, (string) $published->locale, $new);
        }

        foreach (Term::query()->get() as $term) {
            $kind = match ($term->taxonomy) {
                'post_category' => 'post_category', 'product_category' => 'product_category', 'post_tag','product_tag','tag' => 'tag', default => null
            };
            if (! $kind) {
                continue;
            }
            $pattern = (string) ($patterns['url.'.$kind] ?? Settings::get('url.'.$kind, null));
            if (! $pattern) {
                continue;
            }
            $this->urls->validatePattern($kind, $pattern);
            $slug = (string) $term->slug;
            if ((string) ($patterns['url.taxonomy_hierarchical'] ?? Settings::get('url.taxonomy_hierarchical', '0')) === '1') {
                $slug = $this->termSlugPath($term);
            }
            $new = $this->urls->normalize(str_replace('{slug}', $slug, $pattern));
            $changes[] = $this->change($kind, (int) $term->id, 'vi', $new);
        }

        foreach (['post' => 1, 'product' => 2] as $type => $id) {
            $key = 'url.'.$type.'_archive';
            $pattern = (string) ($patterns[$key] ?? Settings::get($key, $type === 'post' ? '/tin-tuc' : '/san-pham'));
            $this->urls->validatePattern($type.'_archive', $pattern);
            foreach (['vi', 'en'] as $locale) {
                $path = $this->urls->normalize($pattern);
                if ($locale === 'en' && ! str_starts_with($path, '/en/')) {
                    $path = '/en'.$path;
                }
                $changes[] = $this->change($type.'_archive', $id, $locale, $path);
            }
        }

        $seen = [];
        $collisions = [];
        foreach ($changes as $change) {
            $identity = $change['kind'].':'.$change['id'].':'.$change['locale'];
            if (isset($seen[$change['new']]) && $seen[$change['new']] !== $identity) {
                $collisions[] = $change['new'].' (trùng trong đợt áp dụng)';
            }
            $seen[$change['new']] = $identity;
            $existing = DB::table('url_registry')->where('path', $change['new'])->first();
            if ($existing && (($existing->target_kind ?? 'content') !== $change['kind'] || (int) ($existing->target_id ?? $existing->content_id) !== $change['id'])) {
                $collisions[] = $change['new'].' (đang được dùng)';
            }
        }

        $uniqueAliases = [];
        $aliasOwners = [];
        foreach ($aliases as $alias) {
            $identity = $alias['kind'].':'.$alias['id'].':'.$alias['locale'];
            $aliasOwners[$alias['path']] ??= $identity;
            if ($aliasOwners[$alias['path']] !== $identity) $collisions[] = $alias['path'].' (bí danh homepage trùng đích)';
            $uniqueAliases[$alias['path'].':'.$identity] = $alias;

            foreach ($changes as $change) {
                $changeIdentity = $change['kind'].':'.$change['id'].':'.$change['locale'];
                if ($change['new'] === $alias['path'] && $changeIdentity !== $identity) {
                    $collisions[] = $alias['path'].' (trùng bí danh homepage)';
                }
            }

            $existing = DB::table('url_registry')->where('path', $alias['path'])->first();
            if ($existing && (($existing->target_kind ?? 'content') !== $alias['kind'] || (int) ($existing->target_id ?? $existing->content_id) !== $alias['id'])) {
                $collisions[] = $alias['path'].' (bí danh homepage đang được dùng)';
            }
        }

        return ['changes' => $changes, 'aliases' => array_values($uniqueAliases), 'collisions' => array_values(array_unique($collisions))];
    }

    /** @param array<string,string> $patterns */
    public function apply(array $patterns): array
    {
        $plan = $this->dryRun($patterns);
        if ($plan['collisions'] !== []) {
            return $plan;
        }

        DB::transaction(function () use ($patterns, $plan): void {
            foreach ($plan['changes'] as $change) {
                $old = $change['old'];
                $contentId = $change['kind'] === 'content' ? $change['id'] : null;
                $this->urls->reserveTarget($change['kind'], $change['id'], $change['locale'], $change['new'], $contentId);
                if ($old && $old !== $change['new']) {
                    DB::table('url_registry')->where('path', $old)->update(['canonical' => false, 'redirect_path' => $change['new'], 'status_code' => 301]);
                }
                DB::table('url_registry')->where('target_kind', $change['kind'])->where('target_id', $change['id'])->where('locale', $change['locale'])->where('canonical', false)->update(['redirect_path' => $change['new'], 'status_code' => 301]);
            }
            foreach ($plan['aliases'] as $alias) {
                $route = UrlRoute::query()->where('path', $alias['path'])->lockForUpdate()->first();
                if ($route && (($route->target_kind ?? 'content') !== $alias['kind'] || (int) ($route->target_id ?? $route->content_id) !== $alias['id'])) {
                    throw \Illuminate\Validation\ValidationException::withMessages(['path' => 'URL alias đã được dùng trong lúc áp dụng.']);
                }
                $route ??= UrlRoute::query()->create([
                    'path' => $alias['path'], 'content_id' => $alias['kind'] === 'content' ? $alias['id'] : null,
                    'target_kind' => $alias['kind'], 'target_id' => $alias['id'], 'locale' => $alias['locale'], 'canonical' => false,
                ]);
                $route->forceFill([
                    'content_id' => $alias['kind'] === 'content' ? $alias['id'] : null,
                    'target_kind' => $alias['kind'], 'target_id' => $alias['id'], 'locale' => $alias['locale'],
                    'canonical' => false, 'redirect_path' => $alias['redirect'], 'status_code' => 301,
                ])->save();
            }
            foreach ($patterns as $key => $value) {
                if (in_array($key, [...self::PATTERN_KEYS, 'url.page_hierarchical', 'url.taxonomy_hierarchical'], true)) {
                    Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
                }
            }
        }, 3);

        return $plan;
    }

    private function change(string $kind, int $id, string $locale, string $new): array
    {
        return ['kind' => $kind, 'id' => $id, 'locale' => $locale, 'old' => $this->urls->pathForTarget($kind, $id, $locale), 'new' => $new];
    }

    private function termSlugPath(Term $term): string
    {
        $parts = [];
        $seen = [];
        $cursor = $term;
        while ($cursor && ! in_array((int) $cursor->id, $seen, true) && count($seen) < 20) {
            $seen[] = (int) $cursor->id;
            array_unshift($parts, (string) $cursor->slug);
            $cursor = $cursor->parent;
        }

        return implode('/', $parts);
    }

    private function pageSlugPath(Content $content, array $publishedSnapshot): string
    {
        $parts = [(string) ($publishedSnapshot['slug'] ?? $content->slug)];
        $seen = [(int) $content->id];
        $parentId = $publishedSnapshot['parent_id'] ?? null;
        while ($parentId && count($seen) < 20) {
            $parentId = (int) $parentId;
            if (in_array($parentId, $seen, true)) {
                break;
            }
            $seen[] = $parentId;
            $parent = Content::query()->find($parentId);
            if (! $parent) {
                break;
            }
            $parentPublished=PublishedContent::query()->where('content_id',$parent->id)->first();
            if(!$parentPublished)break;
            array_unshift($parts, (string) ($parentPublished->snapshot['slug'] ?? $parent->slug));
            $parentId = $parentPublished->snapshot['parent_id'] ?? null;
        }

        return implode('/',$parts);
    }
}
