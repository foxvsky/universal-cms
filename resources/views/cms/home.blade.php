@extends('cms.layout')
@section('content')
<div class="container">
<section class="hero">
  @if($eyebrow=\App\Cms\Core\Settings::get('site.home.eyebrow',''))<p class="eyebrow">{{ $eyebrow }}</p>@endif
  <h1>{{ \App\Cms\Core\Settings::get('site.name','Universal CMS') }}</h1>
  <p>{{ \App\Cms\Core\Settings::get('site.description','Khám phá sản phẩm và thông tin mới nhất.') }}</p>
  @if($productArchive=app(\App\Cms\Routing\UrlRegistry::class)->archivePath('product',app()->getLocale()))<a class="button-link" href="{{ $productArchive }}">Xem sản phẩm</a>@endif
</section>
@php($homeSlider=app(\App\Cms\Rendering\ComponentRegistry::class)->render('slider',['name'=>'homepage-slider']))
@if($homeSlider)<div class="section hero-slider">{!! $homeSlider !!}</div>@endif

<section class="section">
  <div class="section-head">
    <h2 class="section-heading">Sản phẩm mới nhất</h2>
    @if($productArchive=app(\App\Cms\Routing\UrlRegistry::class)->archivePath('product',app()->getLocale()))<a class="text-link" href="{{ $productArchive }}">Xem tất cả</a>@endif
  </div>
  @include('cms.cards',['records'=>$products])
</section>

<section class="section">
  <div class="section-head">
    <h2 class="section-heading">Bài viết mới</h2>
    @if($postArchive=app(\App\Cms\Routing\UrlRegistry::class)->archivePath('post',app()->getLocale()))<a class="text-link" href="{{ $postArchive }}">Xem tất cả</a>@endif
  </div>
  @include('cms.cards',['records'=>$posts])
</section>
</div>
@endsection
