<div class="grid-cards">
@forelse($records as $r)
@php($s=$r->snapshot)
@php($url=app(\App\Cms\Routing\UrlRegistry::class)->pathFor($r->content_id))
@php($image=app(\App\Cms\Media\MediaUrl::class)->url($s['featured_media_id']??null,$r->type==='product'?'product-card':'blog-cover'))
@if($url)
<article class="card"><a href="{{ $url }}">
@if($image)<img class="thumb" loading="lazy" src="{{ $image }}" alt="{{ $s['title'] }}">@else<div class="thumb placeholder">Chưa có ảnh</div>@endif
<div class="card-body"><h3>{{ $s['title'] }}</h3>@if($r->type==='product' && $r->price!==null)<p class="price">{{ number_format((float)$r->price,0,',','.') }} ₫</p>@endif
@if(!empty($s['excerpt']))<p class="muted">{{ \Illuminate\Support\Str::limit($s['excerpt'],100) }}</p>@endif</div></a></article>
@endif
@empty <p class="empty">Chưa có nội dung xuất bản.</p>
@endforelse
</div>
