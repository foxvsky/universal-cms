@extends('cms.layout',['blank'=>($s['layout']??'')==='blank'])
@section('content')
@php($layout=$s['layout']??'boxed')
<div class="container section"><div class="content-layout {{ $layout }}">
@if(in_array($layout,['left','both']))<aside>@include('cms.widgets',['area'=>'left'])</aside>@endif
<article class="content">
@if($hero=app(\App\Cms\Media\MediaUrl::class)->url($s['hero_media_id']??null,'banner-desktop'))@php($heroMedia=\App\Models\Media::query()->whereKey((int)$s['hero_media_id'])->where('is_private',false)->first())<picture>@if($heroMobile=app(\App\Cms\Media\MediaUrl::class)->url($s['hero_mobile_media_id']??null,'banner-mobile'))<source media="(max-width:640px)" srcset="{{ $heroMobile }}">@endif<img src="{{ $hero }}" alt="{{ $heroMedia?->alt ?: $s['title'] }}" @if($heroMedia?->width)width="{{ $heroMedia->width }}"@endif @if($heroMedia?->height)height="{{ $heroMedia->height }}"@endif></picture>@endif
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
@if($image && $record->type!=='product')@php($srcset=app(\App\Cms\Media\MediaUrl::class)->srcset($s['featured_media_id']??null,['admin-thumb','product-card','product-detail','blog-cover']))<img loading="lazy" @if($srcset)srcset="{{ $srcset }}" sizes="(max-width: 768px) 100vw, 960px" @endif src="{{ $image }}" alt="{{ $s['title'] }}" width="960" style="margin:20px 0">@endif
@if($record->type==='product')
@php($price=app(\App\Cms\Content\PricePresenter::class)->present($s['price']??$record->price,$s['sale_price']??null,$s['currency']??null))
@if($price['quote_only'])<p class="price-quote">Liên hệ báo giá</p>@else<p class="price text-xl">@if($price['on_sale'])<span class="price-original">{{ $price['original'] }}</span>@endif{{ $price['current'] }}</p>@endif
@endif
@if($record->type==='product')
@php($galleryIds=array_values(array_unique(array_filter(array_merge([$s['featured_media_id']??null],$s['gallery']??[])))))
@php($galleryMedia=\App\Models\Media::query()->whereIn('id',$galleryIds)->where('is_private',false)->get()->keyBy('id'))
@php($galleryItems=collect($galleryIds)->map(fn($id)=>$galleryMedia->get((int)$id))->filter()->values())
<section class="product-gallery" data-product-gallery aria-label="Thư viện ảnh {{ $s['title'] }}">
  @if($galleryItems->isEmpty())
    <div class="gallery-fallback" role="img" aria-label="Chưa có hình ảnh cho sản phẩm">Chưa có hình ảnh cho sản phẩm</div>
  @else
    <div class="product-gallery-stage">
      <div class="swiper" data-gallery-main>
        <div class="swiper-wrapper">
          @foreach($galleryItems as $index=>$media)
            @php($src=app(\App\Cms\Media\MediaUrl::class)->url((int)$media->id,'product-detail'))
            <div class="swiper-slide">
              @if($src)<button class="gallery-image-button" type="button" data-gallery-zoom aria-label="Phóng to {{ $media->alt ?: $s['title'] }}"><img data-gallery-image src="{{ $src }}" alt="{{ $media->alt ?: $s['title'] }}" width="{{ $media->width }}" height="{{ $media->height }}" @if($index>0)loading="lazy"@else fetchpriority="high"@endif></button><div class="gallery-fallback" data-gallery-image-fallback hidden role="img" aria-label="Ảnh sản phẩm không khả dụng">Ảnh không khả dụng</div>
              @else<div class="gallery-fallback" role="img" aria-label="Ảnh sản phẩm không khả dụng">Ảnh không khả dụng</div>@endif
            </div>
          @endforeach
        </div>
      </div>
      @if($galleryItems->count()>1)
        <div class="gallery-controls"><button type="button" data-gallery-prev aria-label="Ảnh trước">‹</button><span data-gallery-count aria-live="polite">1 / {{ $galleryItems->count() }}</span><button type="button" data-gallery-next aria-label="Ảnh tiếp theo">›</button></div>
        <div class="gallery-thumbnails" role="group" aria-label="Chọn ảnh sản phẩm">
          @foreach($galleryItems as $index=>$media)
            @php($thumb=app(\App\Cms\Media\MediaUrl::class)->thumbnailUrl($media,'product-card') ?: app(\App\Cms\Media\MediaUrl::class)->thumbnailUrl($media,'admin-thumb'))
            @if($thumb)<button type="button" data-gallery-thumb="{{ $index }}" aria-label="Hiện ảnh {{ $index+1 }}: {{ $media->alt ?: $s['title'] }}" aria-current="{{ $index===0?'true':'false' }}"><img src="{{ $thumb }}" alt="" width="96" height="96" loading="lazy"></button>
            @else<button type="button" class="gallery-thumb-fallback" data-gallery-thumb="{{ $index }}" aria-label="Hiện ảnh {{ $index+1 }}: {{ $media->alt ?: $s['title'] }}" aria-current="{{ $index===0?'true':'false' }}">{{ $index+1 }}</button>@endif
          @endforeach
        </div>
      @endif
    </div>
    <dialog class="gallery-lightbox" data-gallery-lightbox aria-label="Phóng to ảnh sản phẩm"><button type="button" data-gallery-close class="gallery-lightbox-close">Đóng</button><img data-gallery-lightbox-image alt=""></dialog>
  @endif
</section>
@elseif(!empty($s['gallery']))<div class="gallery">@foreach($s['gallery'] as $id) @if($src=app(\App\Cms\Media\MediaUrl::class)->url((int)$id,'product-card'))<img src="{{ $src }}" loading="lazy" alt="{{ $s['title'] }}">@endif @endforeach</div>@endif
@include('cms.widgets',['area'=>'before-content'])
@if(!empty($toc))
<nav class="toc" aria-label="Mục lục">
  <strong>Mục lục</strong>
  @include('cms.toc-list',['items'=>$toc])
</nav>
@endif
<div class="content-body">{!! $body !!}</div>@include('cms.widgets',['area'=>'after-content'])
@php($related=app(\App\Cms\Content\QueryEngine::class)->related($record))
@if($related->isNotEmpty())<section class="section"><h2 class="section-heading">Nội dung liên quan</h2>@include('cms.cards',['records'=>$related])</section>@endif
</article>
@if(in_array($layout,['right','both']))<aside>@include('cms.widgets',['area'=>'right'])</aside>@endif
</div></div>
@endsection
