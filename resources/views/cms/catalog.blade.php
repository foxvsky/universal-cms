@extends('cms.layout')
@section('title',e(app(\App\Cms\Content\TypeRegistry::class)->options()[$type]??$type))
@section('content')
<div class="container section"><h1>{{ app(\App\Cms\Content\TypeRegistry::class)->options()[$type]??$type }}</h1>
<form method="GET" class="cms-form"><label>Danh mục<select name="term"><option value="">Tất cả</option>@foreach(\App\Models\Term::orderBy('name')->get() as $term)<option value="{{ $term->id }}" @selected((string)request('term')===(string)$term->id)>{{ $term->name }}</option>@endforeach</select></label>
<label>Sắp xếp<select name="order">@foreach(['latest'=>'Mới nhất','featured'=>'Nổi bật','name'=>'Tên','price_asc'=>'Giá tăng'] as $key=>$label)<option value="{{ $key }}" @selected(request('order')===$key)>{{ $label }}</option>@endforeach</select></label>
<input type="hidden" name="locale" value="{{ app()->getLocale() }}">
@foreach(\App\Models\FieldDefinition::where('content_type',$type)->where('is_public',true)->whereIn('field_type',['text','select','number'])->orderBy('sort')->get() as $field)
<label>{{ $field->label }}<input name="fields[{{ $field->key }}]" value="{{ request('fields.'.$field->key) }}"></label>
@endforeach
<button class="button-link">Lọc</button></form>
@include('cms.cards',['records'=>$records])
{{ $records->links() }}</div>
@endsection
