@php($resolver=app(\App\Cms\Appearance\MenuResolver::class))
@php($diagnostics=[])
<ul class="menu">
@foreach($menu->items??[] as $item)
@php($path=$resolver->path($item))
@php($warning=auth()->user()?->can('viewAny',\App\Models\Menu::class)?$resolver->diagnostic($item):null)
@if($path || !empty($item['children']) || $warning)
<li>
  @if($path)<a href="{{ $path }}">{{ $item['label']??'' }}</a>
  @elseif($warning)@php($diagnostics[]=['label'=>$item['label']??'Mục menu','message'=>$warning])@endif
  @if(!empty($item['children']))
  <details class="menu-dropdown"><summary>{{ $path?'Mở danh mục':($item['label']??'Danh mục') }}</summary><ul>
    @foreach($item['children'] as $child)
      @php($childPath=$resolver->path($child))
      @php($childWarning=auth()->user()?->can('viewAny',\App\Models\Menu::class)?$resolver->diagnostic($child):null)
      @if($childPath)<li><a href="{{ $childPath }}">{{ $child['label']??'' }}</a></li>
      @elseif($childWarning)@php($diagnostics[]=['label'=>$child['label']??'Mục menu','message'=>$childWarning])@endif
    @endforeach
  </ul></details>
  @endif
</li>
@endif
@endforeach
@if($diagnostics)
<li>
  <details class="menu-diagnostics">
    <summary>Kiểm tra liên kết <span>({{ count($diagnostics) }})</span></summary>
    <ul class="menu-diagnostics-list" aria-label="Các liên kết cần kiểm tra">
      @foreach($diagnostics as $diagnostic)<li role="status"><strong>{{ $diagnostic['label'] }}</strong><p>{{ $diagnostic['message'] }}</p></li>@endforeach
    </ul>
  </details>
</li>
@endif
</ul>
