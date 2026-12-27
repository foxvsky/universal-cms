<ul>
  @foreach($items as $item)
    <li class="toc-level-{{ (int)($item['level'] ?? 2) }}">
      <a href="#{{ $item['id'] }}">{{ $item['text'] }}</a>
      @if(!empty($item['children'])) @include('cms.toc-list',['items'=>$item['children']]) @endif
    </li>
  @endforeach
</ul>
