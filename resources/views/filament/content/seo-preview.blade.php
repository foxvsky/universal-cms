<div class="rounded-xl border border-gray-200 bg-white p-4 dark:border-gray-700 dark:bg-gray-900">
    <p class="mb-1 text-sm font-semibold text-gray-500 dark:text-gray-400">Xem trước Google</p>
    <p class="mb-1 text-lg font-medium text-blue-700 dark:text-blue-300">{{ $title }}</p>
    <p class="mb-1 text-sm text-green-800 dark:text-green-300">{{ $path }}</p>
    <p class="text-sm text-gray-700 dark:text-gray-300">{{ \Illuminate\Support\Str::limit($description, 160) }}</p>
</div>
