@extends('cms.layout')
@section('content')
<div class="container">
@php($homeSlider=app(\App\Cms\Rendering\ComponentRegistry::class)->render('slider',['name'=>'homepage-slider']))
@if($homeSlider)<div class="section hero-slider">{!! $homeSlider !!}</div>@else
<section class="hero solar-hero">
  <p class="eyebrow">Giải pháp năng lượng sạch</p>
  <h1>{{ \App\Cms\Core\Settings::get('site.name','Universal CMS') }}</h1>
  <p>{{ \App\Cms\Core\Settings::get('site.description','Khám phá sản phẩm và thông tin mới nhất.') }}</p>
  <div class="hero-actions">
    <a class="button-link" href="/catalog/product">Xem sản phẩm</a>
    <a class="button-link secondary" href="/forms/bao-gia-solar">Nhận báo giá</a>
  </div>
</section>
@endif

<section class="trust-strip" aria-label="Điểm nổi bật">
  <div class="trust-item"><strong>Tiết kiệm điện</strong><span>Giảm chi phí hàng tháng</span></div>
  <div class="trust-item"><strong>Thiết bị chính hãng</strong><span>Tấm pin, inverter, lưu trữ</span></div>
  <div class="trust-item"><strong>Tư vấn nhanh</strong><span>Giải pháp cho gia đình & doanh nghiệp</span></div>
</section>

<section class="section">
  <div class="section-head">
    <div><p class="eyebrow">Danh mục nổi bật</p><h2 class="section-heading">Sản phẩm điện mặt trời</h2></div>
    <a class="text-link" href="/catalog/product">Xem tất cả</a>
  </div>
  @include('cms.cards',['records'=>$products])
</section>

<section class="section solar-cta-band">
  <div>
    <p class="eyebrow">Solar Demo</p>
    <h2>Bạn cần giải pháp phù hợp cho mái nhà?</h2>
    <p>Để lại nhu cầu để nhận tư vấn cấu hình và báo giá phù hợp.</p>
  </div>
  <a class="button-link" href="/forms/bao-gia-solar">Liên hệ báo giá</a>
</section>

<section class="section">
  <div class="section-head">
    <div><p class="eyebrow">Kiến thức & tin tức</p><h2 class="section-heading">Bài viết mới</h2></div>
    <a class="text-link" href="/catalog/post">Xem tất cả</a>
  </div>
  @include('cms.cards',['records'=>$posts])
</section>
</div>
@endsection
