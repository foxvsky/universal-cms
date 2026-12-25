@extends('cms.layout')
@section('title','Tìm kiếm')
@section('seo')<meta name="robots" content="noindex,follow">@endsection
@section('content')
<div class="container section"><h1 class="section-heading">Kết quả tìm kiếm: {{ $q }}</h1>@include('cms.cards',['records'=>$records])<div class="pagination">{{ $records->links() }}</div></div>
@endsection
