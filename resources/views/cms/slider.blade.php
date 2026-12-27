<div class="slider-wrap" data-cms-slider data-autoplay="{{ (int)$slider->autoplay }}" data-loop="{{ (int)$slider->loop }}" data-delay="{{ $slider->delay }}" data-mobile="{{ $slider->display_config['mobile']??1 }}" data-tablet="{{ $slider->display_config['tablet']??1 }}" data-desktop="{{ $slider->display_config['desktop']??1 }}">
<div class="swiper"><div class="swiper-wrapper">
@foreach(app(\App\Cms\Appearance\SliderResolver::class)->items($slider) as $item)
@php($mediaId=(int)($item['media_id']??$item['image_id']??0))
@php($slideMedia=\App\Models\Media::query()->whereKey($mediaId)->where('is_private',false)->first())
@php($src=app(\App\Cms\Media\MediaUrl::class)->url($mediaId,'banner-desktop'))
@php($mobile=app(\App\Cms\Media\MediaUrl::class)->url((int)($item['mobile_media_id']??0),'banner-mobile'))
@if($src)<div class="swiper-slide"><picture>@if($mobile)<source media="(max-width: 640px)" srcset="{{ $mobile }}">@endif<img src="{{ $src }}" alt="{{ $slideMedia?->alt ?: ($item['title']??'') }}" loading="{{ $loop->first?'eager':'lazy' }}" @if($loop->first)fetchpriority="high"@endif @if($slideMedia?->width)width="{{ $slideMedia->width }}"@endif @if($slideMedia?->height)height="{{ $slideMedia->height }}"@endif></picture>
<div class="slide-copy"><h2>{{ $item['title']??'' }}</h2><p>{{ $item['description']??$item['subtitle']??'' }}</p>@if(!empty($item['link']))<a class="button-link" href="{{ $item['link'] }}">Xem thêm</a>@elseif(!empty($item['link_warning']) && auth()->user()?->can('viewAny',\App\Models\Slider::class))<span class="cms-component-warning" role="status">Liên kết slide không khả dụng.</span>@endif</div></div>@endif
@endforeach
</div><div class="swiper-pagination"></div></div>
<div class="slider-controls"><button type="button" data-prev aria-label="Slide trước">‹</button><button type="button" data-next aria-label="Slide sau">›</button>@if($slider->autoplay)<button type="button" data-pause>Tạm dừng</button>@endif</div>
</div>
