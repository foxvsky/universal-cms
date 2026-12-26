<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('title',e(\App\Cms\Core\Settings::get('site.name','Universal CMS')))</title>
<meta name="description" content="@yield('description',e(\App\Cms\Core\Settings::get('site.description','')))">
<meta name="theme-color" content="#0f766e">
@yield('seo')
@vite(['resources/css/app.css','resources/js/app.js'])
</head>
<body style="{{ app(\App\Cms\Appearance\DesignTokens::class)->css() }}">
@if(!($blank??false))
<a class="skip-link" href="#main-content">Bỏ qua đến nội dung</a>
<header class="site-header">
  <div class="container header-row">
    <a class="brand" href="/" aria-label="Trang chủ">
      <span class="brand-mark" aria-hidden="true">☀</span>
      <span class="brand-name">{{ \App\Cms\Core\Settings::get('site.name','Universal CMS') }}</span>
    </a>
    <button class="nav-toggle" type="button" aria-expanded="false" aria-controls="main-nav" onclick="const n=document.getElementById('main-nav');const open=this.getAttribute('aria-expanded')==='true';this.setAttribute('aria-expanded',String(!open));n.classList.toggle('open',!open);">
      <span></span><span></span><span></span><span class="sr-only">Menu</span>
    </button>
    <nav id="main-nav" class="main-nav" aria-label="Điều hướng chính">
      {!! app(\App\Cms\Rendering\ComponentRegistry::class)->render('menu',['name'=>'primary']) !!}
    </nav>
    <form class="header-search" action="/search" role="search">
      <label class="sr-only" for="q">Tìm kiếm</label>
      <input id="q" class="search-input" type="search" name="q" value="{{ request('q') }}" placeholder="Tìm sản phẩm, bài viết..." aria-label="Tìm kiếm">
    </form>
  </div>
</header>
@endif
<main id="main-content"><div class="container">@include('cms.widgets',['area'=>'after-header'])</div>@yield('content')</main>
@if(!($blank??false))
<footer class="site-footer">
  <div class="container footer-grid">
    <div>
      <div class="footer-brand"><span class="brand-mark" aria-hidden="true">☀</span> {{ \App\Cms\Core\Settings::get('site.name','Universal CMS') }}</div>
      <p class="muted">{{ \App\Cms\Core\Settings::get('site.description','') }}</p>
      @if($hotline=\App\Cms\Core\Settings::get('site.hotline',''))
      <p><strong>Hotline:</strong> <a href="tel:{{ preg_replace('/\s+/','',$hotline) }}">{{ $hotline }}</a></p>
      @endif
      <a class="button-link" href="/forms/bao-gia-solar">Nhận báo giá</a>
    </div>
    <div>
      <h3>Điều hướng</h3>
      <nav aria-label="Footer">{!! app(\App\Cms\Rendering\ComponentRegistry::class)->render('menu',['name'=>'primary']) !!}</nav>
    </div>
    <div>
      <h3>Danh mục</h3>
      <ul class="footer-links">
        <li><a href="/catalog/product">Sản phẩm Solar</a></li>
        <li><a href="/catalog/post">Tin tức & kiến thức</a></li>
        <li><a href="/search">Tìm kiếm</a></li>
      </ul>
    </div>
  </div>
  <div class="container footer-bottom">@include('cms.widgets',['area'=>'footer'])<p>{{ \App\Cms\Core\Settings::get('site.footer','Universal CMS') }}</p></div>
</footer>
@endif
</body></html>
