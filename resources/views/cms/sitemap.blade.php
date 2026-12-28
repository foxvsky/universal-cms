{!! '<' . '?xml version="1.0" encoding="UTF-8"?>' !!}
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:xhtml="http://www.w3.org/1999/xhtml">
@foreach($entries as $entry)<url><loc>{{ rtrim(config('app.url'),'/').$entry['path'] }}</loc>@foreach($entry['hreflang'] as $locale => $url)<xhtml:link rel="alternate" hreflang="{{ $locale }}" href="{{ $url }}" />@endforeach</url>@endforeach
</urlset>
