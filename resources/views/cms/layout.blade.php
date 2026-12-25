<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title',e(\App\Cms\Core\Settings::get('site.name','Universal CMS')))</title>
<meta name="description" content="@yield('description',e(\App\Cms\Core\Settings::get('site.description','')))">
@yield('seo')
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body style="{{ app(\App\Cms\Appearance\DesignTokens::class)->css() }}">
@if(!($blank??false))
<header class="site-header"><div class="container header-row"><a class="brand" href="/">{{ \App\Cms\Core\Settings::get('site.name','Universal CMS') }}</a>
<nav aria-label="Điều hướng chính">{!! app(\App\Cms\Rendering\ComponentRegistry::class)->render('menu',['name'=>'primary']) !!}</nav>
<form action="/search"><input class="search-input" type="search" name="q" placeholder="Tìm kiếm…" aria-label="Tìm kiếm"></form></div></header>
@endif
<main><div class="container">@include('cms.widgets',['area'=>'after-header'])</div>@yield('content')</main>
@if(!($blank??false))
<footer class="site-footer"><div class="container">@include('cms.widgets',['area'=>'footer'])<p>{{ \App\Cms\Core\Settings::get('site.footer','Universal CMS') }}</p></div></footer>
@endif
</body></html>
