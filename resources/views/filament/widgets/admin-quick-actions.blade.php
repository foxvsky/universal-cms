<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">Lối tắt công việc</x-slot>
        <x-slot name="description">Đi thẳng tới những việc bạn được phép thực hiện.</x-slot>

        <div class="grid grid-cols-1 gap-x-8 gap-y-6 sm:grid-cols-2 2xl:grid-cols-4">
            @foreach ($groups as $group)
                <section aria-labelledby="quick-actions-{{ \Illuminate\Support\Str::slug($group['heading']) }}">
                    <h3 id="quick-actions-{{ \Illuminate\Support\Str::slug($group['heading']) }}" class="mb-2 text-sm font-semibold text-gray-950 dark:text-white">
                        {{ $group['heading'] }}
                    </h3>
                    <ul class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach ($group['items'] as $item)
                            <li>
                                <a href="{{ $item['url'] }}" class="group flex min-h-12 items-center gap-3 py-2 text-sm text-gray-700 transition-colors hover:text-primary-600 focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-primary-600 dark:text-gray-200 dark:hover:text-primary-400 dark:focus-visible:outline-primary-400">
                                    <x-filament::icon :icon="$item['icon']" class="size-5 shrink-0 text-primary-600 dark:text-primary-400" />
                                    <span class="min-w-0 flex-1">
                                        <span class="block font-medium">{{ $item['label'] }}</span>
                                        <span class="block text-xs leading-5 text-gray-500 dark:text-gray-400">{{ $item['description'] }}</span>
                                    </span>
                                    <x-filament::icon icon="heroicon-m-arrow-right" class="size-4 shrink-0 text-gray-400 transition-transform group-hover:translate-x-0.5" />
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
