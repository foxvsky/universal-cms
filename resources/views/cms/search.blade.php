@extends('cms.layout')
@section('content')
<div class="container section">
  <div class="section-head">
    <div>
      <h1 class="section-heading">{{ $q !== '' ? 'Kết quả tìm kiếm' : 'Tìm kiếm' }}</h1>
    </div>
  </div>
  <form class="cms-form" action="/search" method="GET" role="search" style="max-width:560px;margin-bottom:24px">
    <label class="cms-form-field"><span>Từ khóa</span><input class="search-input" type="search" name="q" value="{{ $q }}" placeholder="Nhập từ khóa..."></label>
    <div class="catalog-filter-actions"><button class="button-link" type="submit">Tìm kiếm</button>@if($q !== '')<a class="button-link secondary-light" href="{{ route('cms.search') }}">Xóa tìm kiếm</a>@endif</div>
  </form>
  @include('cms.cards',['records'=>$records])
  <div class="pagination">{{ $records->links() }}</div>
</div>
@endsection
