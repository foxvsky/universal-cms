@extends('cms.layout')
@section('content')
<div class="container section">
<div class="section-head catalog-heading"><h1 class="section-heading">{{ app(\App\Cms\Content\TypeRegistry::class)->options()[$type]??$type }}</h1></div>
@php($taxonomy=match($type){'product'=>'product_category','post'=>'post_category',default=>$type.'_category'})
<form method="GET" class="cms-form catalog-filters" aria-label="Bộ lọc {{ mb_strtolower(app(\App\Cms\Content\TypeRegistry::class)->options()[$type]??$type) }}">
<label>Danh mục<select name="term"><option value="">Tất cả danh mục</option>@foreach(\App\Models\Term::where('taxonomy',$taxonomy)->orderBy('name')->get() as $term)<option value="{{ $term->id }}" @selected((string)request('term')===(string)$term->id)>{{ $term->name }}</option>@endforeach</select></label>
<label>Sắp xếp<select name="order">@foreach(['latest'=>'Mới nhất','featured'=>'Nổi bật','name'=>'Tên'] as $key=>$label)<option value="{{ $key }}" @selected(request('order')===$key)>{{ $label }}</option>@endforeach @if($type==='product'&&!($mixedCurrencies??false))<option value="price_asc" @selected(request('order')==='price_asc')>Giá tăng</option>@endif</select></label>
<input type="hidden" name="locale" value="{{ app()->getLocale() }}">
@foreach(\App\Models\FieldDefinition::where('content_type',$type)->where('is_public',true)->where('is_filterable',true)->whereIn('field_type',['text','select','number'])->orderBy('sort')->get() as $field)
<label>{{ $field->label }}<input name="fields[{{ $field->key }}]" value="{{ request('fields.'.$field->key) }}"></label>
@endforeach
<div class="catalog-filter-actions"><button class="button-link" type="submit">Áp dụng</button>@if(request('term')||request('order')||request('fields'))<a class="button-link secondary-light" href="{{ app(\App\Cms\Routing\UrlRegistry::class)->archivePath($type,app()->getLocale()) }}">Đặt lại</a>@endif</div></form>
@if(session('catalog_notice'))<p class="catalog-notice" role="status">{{ session('catalog_notice') }}</p>@endif
@if($type==='product'&&($mixedCurrencies??false))<p class="catalog-notice" role="status">Giá hiển thị theo tiền tệ riêng của từng sản phẩm. Không sắp xếp chung khi có nhiều loại tiền tệ.</p>@endif
@include('cms.cards',['records'=>$records])
{{ $records->links() }}</div>
@endsection
