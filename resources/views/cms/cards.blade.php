<div class="grid-cards">
@forelse($records as $r)
@php($s=$r->snapshot)
@php($url=app(\App\Cms\Routing\UrlRegistry::class)->pathFor($r->content_id))
@php($image=app(\App\Cms\Media\MediaUrl::class)->url($s['featured_media_id']??null,$r->type==='product'?'product-card':'blog-cover'))
@php($media=isset($s['featured_media_id'])?\App\Models\Media::query()->whereKey((int)$s['featured_media_id'])->where('is_private',false)->first():null)
@if($url)
<article class="card">
  <a href="{{ $url }}" class="card-link">
    <div class="card-media">
      @if($image)<img class="thumb" loading="lazy" src="{{ $image }}" alt="{{ $media?->alt ?: $s['title'] }}" @if($media?->width)width="{{ $media->width }}"@endif @if($media?->height)height="{{ $media->height }}"@endif>@else<div class="thumb placeholder">Chưa có ảnh</div>@endif
      <span class="card-badge">{{ $r->type==='product'?'Sản phẩm':($r->type==='post'?'Bài viết':'Trang') }}</span>
    </div>
    <div class="card-body">
      <h3>{{ $s['title'] }}</h3>
      @if(!empty($s['excerpt']))<p class="muted">{{ \Illuminate\Support\Str::limit($s['excerpt'],110) }}</p>@endif
      <div class="card-meta">
        @if($r->type==='product')
          @php($price=app(\App\Cms\Content\PricePresenter::class)->present($s['price']??$r->price,$s['sale_price']??null,$s['currency']??null))
          @if($price['quote_only'])<p class="price-quote">Liên hệ báo giá</p>@else
          <p class="price">@if($price['on_sale'])<span class="price-original">{{ $price['original'] }}</span>@endif{{ $price['current'] }}</p>
          @endif
        @else
          <span class="text-link">Xem chi tiết</span>
        @endif
      </div>
    </div>
  </a>
</article>
@endif
@empty
  <div class="empty-state">
    <p class="empty-title">Chưa có nội dung phù hợp</p>
    <p class="muted">Hãy thử thay đổi bộ lọc hoặc quay lại trang chủ.</p>
    <a class="text-link" href="{{ route('cms.home') }}">Về trang chủ</a>
  </div>
@endforelse
</div>
