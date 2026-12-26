<div class="grid-cards">
@forelse($records as $r)
@php($s=$r->snapshot)
@php($url=app(\App\Cms\Routing\UrlRegistry::class)->pathFor($r->content_id))
@php($image=app(\App\Cms\Media\MediaUrl::class)->url($s['featured_media_id']??null,$r->type==='product'?'product-card':'blog-cover'))
@if($url)
<article class="card">
  <a href="{{ $url }}" class="card-link">
    <div class="card-media">
      @if($image)<img class="thumb" loading="lazy" src="{{ $image }}" alt="{{ $s['title'] }}">@else<div class="thumb placeholder">Chưa có ảnh</div>@endif
      <span class="card-badge">{{ $r->type==='product'?'Sản phẩm':($r->type==='post'?'Bài viết':'Trang') }}</span>
    </div>
    <div class="card-body">
      <h3>{{ $s['title'] }}</h3>
      @if(!empty($s['excerpt']))<p class="muted">{{ \Illuminate\Support\Str::limit($s['excerpt'],110) }}</p>@endif
      <div class="card-meta">
        @if($r->type==='product' && $r->price!==null)
          <p class="price">{{ number_format((float)$r->price,0,',','.') }} ₫</p>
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
    <p class="muted">Hãy thử danh mục khác hoặc quay lại trang chủ.</p>
  </div>
@endforelse
</div>
