@extends('cms.layout')
@section('title','Tìm kiếm')
@section('seo')<meta name="robots" content="noindex,follow">@endsection
@section('content')
<div class="container section">
  <div class="section-head">
    <div>
      <p class="eyebrow">Tìm kiếm</p>
      <h1 class="section-heading">Kết quả cho "{{ $q }}"</h1>
    </div>
  </div>
  <form class="cms-form" action="/search" method="GET" role="search" style="max-width:560px;margin-bottom:24px">
    <label class="cms-form-field"><span>Từ khóa</span><input class="search-input" type="search" name="q" value="{{ $q }}" placeholder="Nhập từ khóa..."></label>
    <button class="button-link" type="submit">Tìm kiếm</button>
  </form>
  @include('cms.cards',['records'=>$records])
  <div class="pagination">{{ $records->links() }}</div>
</div>
@endsection
