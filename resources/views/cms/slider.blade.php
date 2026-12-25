<div class="slider-wrap" data-cms-slider data-autoplay="{{ (int)$slider->autoplay }}" data-loop="{{ (int)$slider->loop }}" data-delay="{{ $slider->delay }}" data-mobile="{{ $slider->display_config['mobile']??1 }}" data-tablet="{{ $slider->display_config['tablet']??1 }}" data-desktop="{{ $slider->display_config['desktop']??1 }}">
<div class="swiper"><div class="swiper-wrapper">
@foreach(app(\App\Cms\Appearance\SliderResolver::class)->items($slider) as $item)
@php($src=app(\App\Cms\Media\MediaUrl::class)->url((int)($item['media_id']??0),'banner-desktop'))
@php($mobile=app(\App\Cms\Media\MediaUrl::class)->url((int)($item['mobile_media_id']??0),'banner-mobile'))
@if($src)<div class="swiper-slide"><picture>@if($mobile)<source media="(max-width: 640px)" srcset="{{ $mobile }}">@endif<img src="{{ $src }}" alt="{{ $item['title']??'' }}" loading="{{ $loop->first?'eager':'lazy' }}"></picture>
<div class="slide-copy"><h2>{{ $item['title']??'' }}</h2><p>{{ $item['description']??'' }}</p>@if(preg_match('~^/(?:[a-z0-9_-]+/)*[a-z0-9_-]*$~D',$item['link']??''))<a class="button-link" href="{{ $item['link'] }}">Xem thêm</a>@endif</div></div>@endif
@endforeach
</div><div class="swiper-pagination"></div></div>
<div class="slider-controls"><button type="button" data-prev aria-label="Slide trước">‹</button><button type="button" data-next aria-label="Slide sau">›</button>@if($slider->autoplay)<button type="button" data-pause>Tạm dừng</button>@endif</div>
</div>
