@if(empty($items))
  <div class="rounded-lg border border-dashed border-gray-300 px-4 py-3 text-sm text-gray-600 dark:border-gray-700 dark:text-gray-300">Thêm tiêu đề H2, H3 hoặc H4 để xem mục lục.</div>
@else
  <nav aria-label="Xem trước mục lục" class="rounded-xl border border-gray-200 bg-white p-4 text-sm dark:border-gray-700 dark:bg-gray-900">
    <strong class="mb-2 block">Mục lục</strong>
    @include('filament.content.toc-preview-list', ['items' => $items])
  </nav>
@endif
