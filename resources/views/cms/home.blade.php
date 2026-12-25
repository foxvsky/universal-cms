@extends('cms.layout')
@section('content')
<div class="container">
@php($homeSlider=app(\App\Cms\Rendering\ComponentRegistry::class)->render('slider',['name'=>'homepage-slider']))
@if($homeSlider)<div class="section">{!! $homeSlider !!}</div>@else
<section class="hero"><h1>{{ \App\Cms\Core\Settings::get('site.name','Universal CMS') }}</h1><p>{{ \App\Cms\Core\Settings::get('site.description','Khám phá sản phẩm và thông tin mới nhất.') }}</p></section>
@endif
<section class="section"><h2 class="section-heading">Sản phẩm nổi bật</h2>@include('cms.cards',['records'=>$products])</section>
<section class="section"><h2 class="section-heading">Bài viết mới</h2>@include('cms.cards',['records'=>$posts])</section>
</div>
@endsection
