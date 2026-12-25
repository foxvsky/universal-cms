<ul class="menu">
@foreach($menu->items??[] as $item)
@php($path=app(\App\Cms\Appearance\MenuResolver::class)->path($item))
@if($path||!empty($item['children']))
<li>@if($path)<a href="{{ $path }}">{{ $item['label']??'' }}</a>@endif
@if(!empty($item['children']))
<details class="menu-dropdown"><summary>{{ $path?'Mở danh mục':($item['label']??'Danh mục') }}</summary><ul>
@foreach($item['children'] as $child) @if($childPath=app(\App\Cms\Appearance\MenuResolver::class)->path($child))<li><a href="{{ $childPath }}">{{ $child['label']??'' }}</a></li>@endif @endforeach
</ul></details>@endif
</li>@endif
@endforeach
</ul>
