@extends('cms.layout')
@section('content')
<section class="container section">
  <nav class="breadcrumb muted" aria-label="Breadcrumb">
    <a href="{{ route('cms.home') }}">Trang chủ</a> /
    @if($archive = app(\App\Cms\Routing\UrlRegistry::class)->archivePath($type,(string)app()->getLocale()))<a href="{{ $archive }}">{{ $type === 'post' ? 'Tin tức' : 'Sản phẩm' }}</a> /@endif
    @if($parent && isset($parentPath))<a href="{{ $parentPath }}">{{ $parent->name }}</a> /@endif
    <span>{{ $term->name }}</span>
  </nav>
  <header class="page-heading">
    @if($image = app(\App\Cms\Media\MediaUrl::class)->url($term->image_media_id,'blog-cover'))@php($termImage=\App\Models\Media::query()->whereKey((int)$term->image_media_id)->where('is_private',false)->first())<img src="{{ $image }}" alt="{{ $termImage?->alt ?: $term->name }}" loading="eager" @if($termImage?->width)width="{{ $termImage->width }}"@endif @if($termImage?->height)height="{{ $termImage->height }}"@endif>@endif
    <h1>{{ $term->name }}</h1>
    @if($term->description)<p>{{ $term->description }}</p>@endif
  </header>
  @if($children->isNotEmpty())
  <nav aria-label="Danh mục con" class="term-children">@foreach($children as $child)
    @php($childPath = app(\App\Cms\Routing\UrlRegistry::class)->pathForTarget($routeKind,(int)$child->id,(string)app()->getLocale()))
    @if($childPath)<a class="button-link secondary-light" href="{{ $childPath }}">{{ $child->name }}</a>@endif
  @endforeach</nav>
  @endif
  @if($records->isEmpty())
    <div class="empty-state"><h2>Chưa có nội dung</h2><p>Nội dung đã xuất bản trong danh mục này sẽ hiển thị tại đây.</p></div>
  @else
    @include('cms.cards',['records'=>$records])
    <nav class="pagination" aria-label="Phân trang">{{ $records->links() }}</nav>
  @endif
</section>
@endsection
