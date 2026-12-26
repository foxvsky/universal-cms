@extends('cms.layout',['blank'=>($s['layout']??'')==='blank'])
@section('title',e(($s['seo_title']??'')?:$s['title']))
@section('description',e(($s['seo_description']??'')?:($s['excerpt']??'')))
@section('seo')
@if($record->translation_group)
@foreach(\App\Models\PublishedContent::where('translation_group',$record->translation_group)->get() as $translation)
@php($translationPath=app(\App\Cms\Routing\UrlRegistry::class)->pathFor($translation->content_id))
@if($translationPath && empty($translation->snapshot['noindex']))<link rel="alternate" hreflang="{{ $translation->locale }}" href="{{ rtrim(config('app.url'),'/').$translationPath }}">@endif
@endforeach
@endif
<link rel="canonical" href="{{ rtrim(config('app.url'),'/').$canonical }}">
<meta name="robots" content="{{ !empty($s['noindex'])?'noindex,follow':'index,follow' }}">
<meta property="og:title" content="{{ ($s['seo_title']??'')?:$s['title'] }}">
<meta property="og:description" content="{{ ($s['seo_description']??'')?:($s['excerpt']??'') }}">
@php($og=app(\App\Cms\Media\MediaUrl::class)->url($s['featured_media_id']??null,'og-image'))
@if($og)<meta property="og:image" content="{{ $og }}">@endif
@php($structured=app(\App\Cms\Content\SeoResolver::class)->schema($record,$canonical,$og))
<script type="application/ld+json">{!! json_encode($structured,JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_UNESCAPED_UNICODE|JSON_UNESCAPED_SLASHES) !!}</script>
@endsection
@section('content')
@php($layout=$s['layout']??'boxed')
<div class="container section"><div class="content-layout {{ $layout }}">
@if(in_array($layout,['left','both']))<aside>@include('cms.widgets',['area'=>'left'])</aside>@endif
<article class="content">
@if($hero=app(\App\Cms\Media\MediaUrl::class)->url($s['hero_media_id']??null,'banner-desktop'))<picture>@if($heroMobile=app(\App\Cms\Media\MediaUrl::class)->url($s['hero_mobile_media_id']??null,'banner-mobile'))<source media="(max-width:640px)" srcset="{{ $heroMobile }}">@endif<img src="{{ $hero }}" alt="{{ $s['title'] }}"></picture>@endif
@php($breadcrumbs = app(\App\Cms\Content\Breadcrumbs::class)->forPublished($record, $s))
<nav class="muted breadcrumb" aria-label="Breadcrumb">
@foreach($breadcrumbs as $i => $crumb)
  @if($i > 0) / @endif
  @if(!empty($crumb['url']) && $i < count($breadcrumbs) - 1)<a href="{{ $crumb['url'] }}">{{ $crumb['label'] }}</a>@else<span>{{ $crumb['label'] }}</span>@endif
@endforeach
</nav>
<h1>{{ $s['title'] }}</h1>
@if(!empty($s['excerpt']))<p class="muted">{{ $s['excerpt'] }}</p>@endif
@php($image=app(\App\Cms\Media\MediaUrl::class)->url($s['featured_media_id']??null,$record->type==='product'?'product-detail':'blog-cover'))
@if($image)@php($srcset=app(\App\Cms\Media\MediaUrl::class)->srcset($s['featured_media_id']??null,['admin-thumb','product-card','product-detail','blog-cover']))<img loading="lazy" @if($srcset)srcset="{{ $srcset }}" sizes="(max-width: 768px) 100vw, 960px" @endif src="{{ $image }}" alt="{{ $s['title'] }}" width="960" style="margin:20px 0">@endif
@if($record->type==='product' && $record->price!==null)<p class="price text-xl">{{ number_format((float)$record->price,0,',','.') }} ₫</p>@endif
@if(!empty($s['gallery']))<div class="gallery">@foreach($s['gallery'] as $id) @if($src=app(\App\Cms\Media\MediaUrl::class)->url((int)$id,'product-card'))<img src="{{ $src }}" loading="lazy" alt="{{ $s['title'] }}">@endif @endforeach</div>@endif
@include('cms.widgets',['area'=>'before-content'])
@if(!empty($toc))
<nav class="toc" aria-label="Mục lục">
  <strong>Mục lục</strong>
  <ul>
    @foreach($toc as $item)
      <li class="toc-level-{{ (int)($item['level'] ?? 2) }}"><a href="#{{ $item['id'] }}">{{ $item['text'] }}</a></li>
    @endforeach
  </ul>
</nav>
@endif
<div class="content-body">{!! $body !!}</div>@include('cms.widgets',['area'=>'after-content'])
@php($related=app(\App\Cms\Content\QueryEngine::class)->related($record))
@if($related->isNotEmpty())<section class="section"><h2 class="section-heading">Nội dung liên quan</h2>@include('cms.cards',['records'=>$related])</section>@endif
</article>
@if(in_array($layout,['right','both']))<aside>@include('cms.widgets',['area'=>'right'])</aside>@endif
</div></div>
@endsection
