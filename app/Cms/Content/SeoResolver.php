<?php

namespace App\Cms\Content;

use App\Cms\Core\Settings;
use App\Cms\Media\MediaUrl;
use App\Cms\Routing\UrlRegistry;
use App\Models\PublishedContent;
use App\Models\Term;

/** Produces escaped-ready metadata and truthful structured data for public pages. */
final class SeoResolver
{
    public function page(string $type, string $title, string $description, string $path, array $options = []): array
    {
        $base = rtrim((string) config('app.url'), '/');
        $canonical = $base.$path;
        $indexable = (bool) ($options['indexable'] ?? true);
        $image = $options['image'] ?? null;
        $language = (string) ($options['language'] ?? app()->getLocale());
        $schema = $options['schema'] ?? ['@type' => 'WebPage', 'name' => $title, 'url' => $canonical];
        if (!isset($schema['@graph'])) {
            $schema['@id'] ??= $canonical.'#webpage';
            $schema['url'] ??= $canonical;
            $schema['name'] ??= $title;
            if ($description !== '') $schema['description'] ??= $description;
            if ($image) $schema['primaryImageOfPage'] ??= ['@type' => 'ImageObject', 'url' => $image];
        }

        return [
            'title' => $title,
            'description' => $description,
            'canonical' => $canonical,
            'robots' => $indexable ? 'index,follow' : 'noindex,follow',
            'og_type' => $type === 'article' ? 'article' : 'website',
            'image' => $image,
            'locale' => $language,
            'schema' => $schema,
            'hreflang' => $options['hreflang'] ?? [],
        ];
    }

    public function content(PublishedContent $record, string $canonical): array
    {
        $snapshot = $record->snapshot;
        $title = trim((string) ($snapshot['seo_title'] ?? '')) ?: (string) $snapshot['title'];
        $description = trim((string) ($snapshot['seo_description'] ?? '')) ?: trim((string) ($snapshot['excerpt'] ?? ''));
        if($description==='')$description=trim((string)Settings::get('site.description',''));
        if($description==='')$description=\Illuminate\Support\Str::limit(trim(strip_tags((string)($snapshot['body']??''))),160);
        if($description==='')$description=(string)$snapshot['title'];
        $mediaId = $snapshot['featured_media_id'] ?? null;
        $image = $mediaId ? app(MediaUrl::class)->url((int) $mediaId, 'og-image') : null;
        $absolute = rtrim((string) config('app.url'), '/').$canonical;
        $schema = match ($record->type) {
            'post' => $this->articleSchema($record, $absolute, $description, $image),
            'product' => $this->productSchema($record, $absolute, $description, $image),
            default => ['@type' => 'WebPage', 'name' => $title, 'url' => $absolute],
        };

        $main = $this->page($record->type === 'post' ? 'article' : 'website', $title, $description, $canonical, [
            'schema' => $schema,
            'image' => $image,
            'indexable' => empty($snapshot['noindex']),
            'language' => (string) $record->locale,
            'hreflang' => $this->translations($record),
        ]);
        $crumbs=(new Breadcrumbs())->forPublished($record,$snapshot);
        $graph=$record->type==='page'&&$canonical==='/'?($this->home()['schema']['@graph']??[]):[];
        if($record->type!=='page')$graph[]=['@type'=>'WebPage','@id'=>$main['canonical'].'#webpage','url'=>$main['canonical'],'name'=>$title,'description'=>$description];
        $graph[]=$main['schema'];
        if(count($crumbs)>1){
            $items=[];
            foreach($crumbs as $index=>$crumb){
                $items[]=['@type'=>'ListItem','position'=>$index+1,'name'=>$crumb['label'],'item'=>!empty($crumb['url'])?rtrim((string)config('app.url'),'/').$crumb['url']:$main['canonical']];
            }
            $graph[]=['@type'=>'BreadcrumbList','@id'=>$main['canonical'].'#breadcrumb','itemListElement'=>$items];
        }
        if(count($graph)>1)$main['schema']=['@graph'=>$graph];
        return $main;
    }

    public function home(): array
    {
        $title = (string) Settings::get('site.name', 'Universal CMS');
        $description = trim((string) Settings::get('site.description', '')) ?: 'Khám phá các sản phẩm và bài viết mới nhất.';
        $base = rtrim((string) config('app.url'), '/');
        $orgId = $base.'/#organization';
        $siteId = $base.'/#website';

        return $this->page('website', $title, $description, '/', ['schema' => ['@graph' => [
            ['@type' => 'Organization', '@id' => $orgId, 'name' => $title, 'url' => $base.'/', 'description' => $description],
            ['@type' => 'WebSite', '@id' => $siteId, 'name' => $title, 'url' => $base.'/', 'description' => $description, 'publisher' => ['@id' => $orgId]],
        ]]]);
    }

    public function term(Term $term, string $canonical, bool $indexable): array
    {
        $title = trim((string) $term->seo_title) ?: (string) $term->name;
        $description = trim((string) $term->seo_description) ?: trim((string)($term->description??''));
        if($description==='')$description=trim((string)Settings::get('site.description',''));
        if($description==='')$description='Nội dung đã xuất bản trong danh mục '.$term->name.'.';
        $image = $term->image_media_id ? app(MediaUrl::class)->url((int) $term->image_media_id, 'og-image') : null;
        return $this->page('website', $title, $description, $canonical, [
            'indexable' => $indexable,
            'image' => $image,
            'schema' => ['@type' => 'CollectionPage', 'name' => $title, 'url' => rtrim((string) config('app.url'), '/').$canonical],
        ]);
    }

    public function itemList(array $seo, iterable $records, string $kind): array
    {
        $items=[]; $position=1;
        foreach($records as $record){
            $path=app(UrlRegistry::class)->pathFor((int)$record->content_id);
            if(!$path)continue;
            $items[]=['@type'=>'ListItem','position'=>$position++,'url'=>rtrim((string)config('app.url'),'/').$path,'name'=>(string)$record->title];
        }
        if($items!==[]){
            $collection=['@type'=>'CollectionPage','@id'=>$seo['canonical'].'#collection','url'=>$seo['canonical'],'name'=>$seo['title'],'mainEntity'=>['@type'=>'ItemList','itemListElement'=>$items]];
            $seo['schema']=['@graph'=>[$collection]];
        }
        return $seo;
    }

    public function schema(PublishedContent $record, string $canonical, ?string $image): array
    {
        return $this->content($record, $canonical)['schema'];
    }

    private function articleSchema(PublishedContent $record, string $url, string $description, ?string $image): array
    {
        $snapshot = $record->snapshot;
        $author = trim((string) ($snapshot['author_name'] ?? $snapshot['author'] ?? ''));
        $schema = [
            '@type' => 'BlogPosting', '@id' => $url.'#article', 'url' => $url,
            'headline' => (string) $snapshot['title'], 'datePublished' => $record->published_at?->toAtomString(),
            'dateModified' => $record->updated_at?->toAtomString() ?: $record->published_at?->toAtomString(),
            'mainEntityOfPage' => ['@type' => 'WebPage', '@id' => $url.'#webpage'],
        ];
        if ($description !== '') $schema['description'] = $description;
        if ($image) $schema['image'] = $image;
        if ($author !== '') $schema['author'] = ['@type' => 'Person', 'name' => $author];
        return $schema;
    }

    private function productSchema(PublishedContent $record, string $url, string $description, ?string $image): array
    {
        $snapshot = $record->snapshot;
        $schema = ['@type' => 'Product', '@id' => $url.'#product', 'url' => $url, 'name' => (string) $snapshot['title']];
        if ($description !== '') $schema['description'] = $description;
        if ($image) $schema['image'] = $image;
        if (!empty($snapshot['sku'])) $schema['sku'] = (string) $snapshot['sku'];
        $price = app(PricePresenter::class)->present($snapshot['price'] ?? $record->price, $snapshot['sale_price'] ?? null, $snapshot['currency'] ?? 'VND');
        if (! $price['quote_only'] && $price['amount'] !== null && preg_match('/^[A-Z]{3}$/', $price['currency'])) {
            $schema['offers'] = ['@type' => 'Offer', 'url' => $url, 'price' => (string) $price['amount'], 'priceCurrency' => $price['currency']];
            if (!empty($snapshot['availability']) && in_array($snapshot['availability'], ['InStock', 'OutOfStock', 'PreOrder', 'BackOrder'], true)) {
                $schema['offers']['availability'] = 'https://schema.org/'.$snapshot['availability'];
            }
        }
        return $schema;
    }

    private function translations(PublishedContent $record): array
    {
        if (!$record->translation_group) return [];
        $links = [];
        foreach (PublishedContent::query()->where('translation_group', $record->translation_group)->get() as $translation) {
            if (!empty($translation->snapshot['noindex'])) continue;
            $path = app(UrlRegistry::class)->pathFor($translation->content_id);
            if ($path) $links[$translation->locale] = rtrim((string) config('app.url'), '/').$path;
        }
        return count($links) > 1 ? $links : [];
    }
}
