<ul class="space-y-1">
  @foreach($items as $item)
    <li class="{{ $item['level'] > 2 ? 'pl-4' : '' }}">
      <a href="#{{ $item['id'] }}" data-editor-toc-link data-toc-id="{{ $item['id'] }}" data-toc-index="{{ $item['index'] ?? 0 }}" class="text-primary-700 hover:underline focus-visible:outline focus-visible:outline-2 dark:text-primary-300">{{ $item['text'] }}</a>
      @if(!empty($item['children'])) @include('filament.content.toc-preview-list',['items'=>$item['children']]) @endif
    </li>
  @endforeach
</ul>
