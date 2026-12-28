@php
    $initialIds = collect($selectedMedia ?? [])->pluck('id')->map(fn($v) => (int)$v)->values()->all();
@endphp
<style>
    /* This custom Filament field is rendered outside the app Vite theme. Keep
       the modal usable even when Tailwind utilities from the app are absent. */
    .ucms-media-picker-dialog { position: fixed !important; inset: 0 !important; z-index: 9999 !important; display: flex; align-items: center; justify-content: center; padding: 16px; }
    .ucms-media-picker-backdrop { position: absolute; inset: 0; background: rgb(3 7 18 / .76); backdrop-filter: blur(3px); }
    .ucms-media-picker-dialog > .absolute:not(.ucms-media-picker-backdrop) { position: absolute; inset: 0; display: flex; align-items: center; justify-content: center; padding: 16px; }
    .ucms-media-picker-panel { position: relative; display: flex; flex-direction: column; width: min(1180px, 100%); height: min(860px, calc(100dvh - 32px)); overflow: hidden; border-radius: 18px; background: #fff; color: #111827; box-shadow: 0 24px 80px rgb(0 0 0 / .35); }
    .dark .ucms-media-picker-panel { background: #111827; color: #f9fafb; }
    .ucms-media-picker-panel > div:first-child,
    .ucms-media-picker-panel > div:last-child { flex: 0 0 auto; padding: 14px 20px; border-color: #e5e7eb; }
    .dark .ucms-media-picker-panel > div:first-child,
    .dark .ucms-media-picker-panel > div:last-child { border-color: #374151; }
    .ucms-media-picker-panel > div:first-child { display: flex; align-items: center; justify-content: space-between; gap: 12px; border-bottom: 1px solid #e5e7eb; }
    .ucms-media-picker-panel > div:first-child h2 { margin: 0; font-size: 18px; font-weight: 700; line-height: 1.35; }
    .ucms-media-picker-panel > div:first-child p { margin: 4px 0 0; font-size: 13px; color: #6b7280; }
    .ucms-media-picker-panel > div:first-child button { display: grid; place-items: center; width: 36px; height: 36px; border: 0; border-radius: 9px; background: transparent; cursor: pointer; }
    .ucms-media-picker-panel > div:nth-child(2) { flex: 0 0 auto; padding: 14px 20px; border-bottom: 1px solid #e5e7eb; }
    .ucms-media-picker-panel > div:nth-child(2) > div:first-child { display: flex; align-items: center; gap: 12px; }
    .ucms-media-picker-panel > div:nth-child(2) > div:nth-child(2) { display: flex; flex-wrap: wrap; align-items: center; gap: 7px; margin-top: 12px; }
    .ucms-media-picker-panel input[type="search"] { width: 100%; min-height: 42px; padding: 9px 12px; border: 1px solid #d1d5db; border-radius: 10px; background: #fff; color: #111827; font-size: 14px; }
    .ucms-media-picker-panel .relative.flex-1 { position: relative; flex: 1 1 auto; min-width: 0; }
    .ucms-media-picker-panel .pointer-events-none.absolute { position: absolute; z-index: 1; top: 0; bottom: 0; left: 12px; display: flex; align-items: center; }
    .ucms-media-picker-panel .pointer-events-none.absolute + input[type="search"] { padding-left: 38px; }
    .ucms-media-picker-panel svg { width: 18px !important; height: 18px !important; max-width: 18px; max-height: 18px; }
    .ucms-media-picker-panel label { display: inline-flex; align-items: center; gap: 8px; flex: 0 0 auto; cursor: pointer; border-radius: 9px; padding: 10px 14px; background: #ea580c; color: #fff; font-size: 13px; font-weight: 650; }
    .ucms-media-picker-panel label input { display: none; }
    .ucms-media-picker-panel button svg,
    .ucms-media-picker-panel label svg { width: 18px !important; height: 18px !important; max-width: 18px; max-height: 18px; flex: 0 0 18px; }
    .ucms-media-picker-body { min-height: 0; flex: 1; overflow-y: auto; padding: 18px; background: #f9fafb; }
    .dark .ucms-media-picker-body { background: #030712; }
    .ucms-media-picker-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 14px; }
    .ucms-media-picker-grid > button { display: block; min-width: 0; overflow: hidden; padding: 0; border: 2px solid #e5e7eb; border-radius: 12px; background: #fff; color: #111827; text-align: left; cursor: pointer; }
    .ucms-media-picker-grid > button[aria-pressed="true"] { border-color: #ea580c; box-shadow: 0 0 0 3px rgb(234 88 12 / .18); }
    .ucms-media-picker-grid > button > span:first-child { position: relative; display: block; width: 100%; aspect-ratio: 1 / 1; overflow: hidden; background: #e5e7eb; }
    .ucms-media-picker-grid img { display: block; width: 100%; height: 100%; object-fit: cover; }
    .ucms-media-picker-grid > button > span:last-child { display: block; padding: 9px 10px; }
    .ucms-media-picker-grid > button > span:last-child > span { display: block; overflow: hidden; text-overflow: ellipsis; white-space: nowrap; }
    .ucms-media-picker-grid svg { max-width: 34px; max-height: 34px; }
    .ucms-media-picker-body > div:nth-last-child(1) { padding-top: 14px; }
    .ucms-media-picker-panel > div:last-child { border-top: 1px solid #e5e7eb; }
    .ucms-media-picker-panel > div:last-child > div:first-child { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; }
    .ucms-media-picker-panel > div:last-child > div:first-child > div { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .ucms-media-picker-clear,
    .ucms-media-picker-cancel,
    .ucms-media-picker-confirm { display: inline-flex; min-height: 42px; align-items: center; justify-content: center; border-radius: 10px; padding: 9px 15px; font-size: 14px; font-weight: 650; line-height: 1.2; cursor: pointer; transition: background-color .15s, border-color .15s, color .15s; }
    .ucms-media-picker-clear { border: 1px solid #9ca3af; background: #fff; color: #1f2937; }
    .ucms-media-picker-clear:hover { border-color: #6b7280; background: #f3f4f6; }
    .ucms-media-picker-cancel { border: 1px solid #6b7280; background: #fff; color: #111827; }
    .ucms-media-picker-cancel:hover { background: #e5e7eb; }
    .ucms-media-picker-confirm { border: 1px solid #c2410c; background: #c2410c; color: #fff; box-shadow: 0 1px 2px rgb(0 0 0 / .12); }
    .ucms-media-picker-confirm:hover { border-color: #9a3412; background: #9a3412; }
    .ucms-media-picker-clear:focus-visible,
    .ucms-media-picker-cancel:focus-visible,
    .ucms-media-picker-confirm:focus-visible { outline: 3px solid #2563eb; outline-offset: 2px; }
    .dark .ucms-media-picker-clear { border-color: #6b7280; background: #1f2937; color: #f9fafb; }
    .dark .ucms-media-picker-clear:hover { background: #374151; }
    .dark .ucms-media-picker-cancel { border-color: #9ca3af; background: #1f2937; color: #fff; }
    .dark .ucms-media-picker-cancel:hover { background: #374151; }
    .ucms-media-picker-trigger { display: flex; width: 100%; align-items: center; gap: 14px; border: 1px solid #9ca3af; border-radius: 12px; background: #fff; padding: 14px; color: #111827; text-align: left; cursor: pointer; transition: border-color .15s, background-color .15s, box-shadow .15s; }
    .ucms-media-picker-trigger:hover { border-color: #c2410c; background: #fff7ed; }
    .ucms-media-picker-trigger:focus-visible { outline: 3px solid #2563eb; outline-offset: 2px; }
    .dark .ucms-media-picker-trigger { border-color: #6b7280; background: #111827; color: #f9fafb; }
    .dark .ucms-media-picker-trigger:hover { border-color: #fb923c; background: #1f2937; }
    .ucms-media-picker-trigger .ucms-media-picker-trigger-title { margin: 0; color: #111827; font-size: 14px; font-weight: 700; }
    .ucms-media-picker-trigger .ucms-media-picker-trigger-hint { margin: 3px 0 0; color: #4b5563; font-size: 12px; }
    .dark .ucms-media-picker-trigger .ucms-media-picker-trigger-title { color: #f9fafb; }
    .dark .ucms-media-picker-trigger .ucms-media-picker-trigger-hint { color: #d1d5db; }
    .ucms-media-picker-field { display: flex; align-items: stretch; gap: 8px; }
    .ucms-media-picker-trigger { flex: 1 1 auto; min-width: 0; }
    .ucms-media-picker-remove { flex: 0 0 auto; align-self: center; min-height: 44px; border: 1px solid #b91c1c; border-radius: 10px; background: #fff; padding: 8px 12px; color: #991b1b; font: inherit; font-size: 13px; font-weight: 650; cursor: pointer; }
    .ucms-media-picker-remove:hover { background: #fef2f2; }
    .dark .ucms-media-picker-remove { border-color: #f87171; background: #1f1115; color: #fecaca; }
    .ucms-media-picker-remove:focus-visible { outline: 3px solid #2563eb; outline-offset: 2px; }
    @media (max-width: 640px) {
        .ucms-media-picker-field { flex-direction: column; }
        .ucms-media-picker-remove { align-self: flex-start; }
        .ucms-media-picker-dialog { align-items: flex-end; padding: 0; }
        .ucms-media-picker-dialog > .absolute:not(.ucms-media-picker-backdrop) { align-items: flex-end; padding: 0; }
        .ucms-media-picker-panel { width: 100%; height: 94dvh; border-radius: 18px 18px 0 0; }
        .ucms-media-picker-panel > div:nth-child(2) { padding: 12px 14px; }
        .ucms-media-picker-body { padding: 12px; }
        .ucms-media-picker-grid { grid-template-columns: repeat(2, minmax(0, 1fr)); gap: 10px; }
        .ucms-media-picker-panel > div:last-child { padding: 12px 14px; }
        .ucms-media-picker-panel > div:last-child > div:first-child { align-items: stretch; }
        .ucms-media-picker-panel > div:last-child > div:first-child > div { justify-content: flex-end; }
    }
</style>
<div
    x-data="mediaPicker({
        statePath: @js($statePath),
        fieldTitle: @js($fieldTitle),
        modalTitle: @js($modalTitle),
        multiple: @js($isMultipleSelection),
        publicOnly: @js($publicOnly ?? false),
        initialSelected: @js($initialIds),
        canUpload: @js($canUpload ?? false),
    })"
    x-init="init()"
    class="media-picker-field ucms-media-picker-field"
    data-media-picker
>
    {{-- Trigger --}}
    <button
        type="button"
        @click="open()"
        class="ucms-media-picker-trigger"
        aria-haspopup="dialog"
            aria-label="{{ count($selectedMedia) ? 'Thay '.$fieldTitle : 'Chọn '.$fieldTitle }}"
    >
        @if(!empty($selectedMedia))
            <div class="flex items-center gap-3">
                <div class="flex -space-x-2">
                    @foreach($selectedMedia as $i => $media)
                        @if($i < 4)
                            @php($thumbSrc = app(\App\Cms\Media\MediaUrl::class)->thumbnailUrl($media, 'admin-thumb', false))
                            @if($thumbSrc)
                                <img src="{{ $thumbSrc }}" alt="" class="h-12 w-12 rounded-lg border-2 border-white object-cover shadow-sm dark:border-gray-900" loading="lazy">
                            @else
                                <span class="flex h-12 w-12 items-center justify-center rounded-lg border-2 border-white bg-gray-100 text-[10px] font-medium text-gray-500 shadow-sm dark:border-gray-900 dark:bg-gray-800">IMG</span>
                            @endif
                        @endif
                    @endforeach
                    @if(count($selectedMedia) > 4)
                        <span class="flex h-12 w-12 items-center justify-center rounded-lg border-2 border-white bg-gray-100 text-xs font-semibold text-gray-600 shadow-sm dark:border-gray-900 dark:bg-gray-800">+{{ count($selectedMedia) - 4 }}</span>
                    @endif
                </div>
                <div class="min-w-0 flex-1">
                    <p class="ucms-media-picker-trigger-title">{{ $fieldTitle }}</p>
                    <p class="truncate text-sm font-medium text-gray-900 dark:text-white">
                        {{ collect($selectedMedia)->pluck('name')->implode(', ') }}
                    </p>
                    <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                        Đã chọn {{ count($selectedMedia) }} ảnh · Nhấn để thay
                    </p>
                </div>
            </div>
        @else
            <div class="flex items-center gap-3">
                <div class="flex h-12 w-12 items-center justify-center rounded-lg border-2 border-dashed border-gray-300 bg-gray-50 text-gray-400 dark:border-gray-600 dark:bg-gray-800">
                    <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21zM8.25 8.25h.008v.008H8.25V8.25z" />
                    </svg>
                </div>
                <div class="min-w-0 flex-1">
                    <p class="ucms-media-picker-trigger-title">Chọn {{ $fieldTitle }}</p>
                    <p class="ucms-media-picker-trigger-hint">Chọn từ Thư viện ảnh{{ $isMultipleSelection ? ' · có thể chọn nhiều ảnh' : '' }}</p>
                </div>
                <span aria-hidden="true" class="shrink-0 text-xl font-semibold text-orange-700 dark:text-orange-300">›</span>
            </div>
        @endif
    </button>
    @if(!empty($selectedMedia))
        <button type="button" class="ucms-media-picker-remove" @click.stop="clear()" aria-label="Gỡ {{ $fieldTitle }}">Gỡ ảnh</button>
    @endif

    {{-- Modal --}}
    <template x-if="openState">
        <div class="fixed inset-0 z-[100] ucms-media-picker-dialog" role="dialog" aria-modal="true" :aria-label="modalTitle" @keydown.escape.window="if(openState) cancel()">
            <div class="absolute inset-0 bg-gray-950/70 backdrop-blur-[2px] ucms-media-picker-backdrop" @click="cancel()"></div>

            <div class="absolute inset-0 flex items-end justify-center p-0 sm:items-center sm:p-4">
                <div class="relative flex h-[92vh] w-full flex-col overflow-hidden rounded-t-2xl bg-white shadow-2xl ring-1 ring-black/5 dark:bg-gray-900 dark:ring-white/10 sm:h-[88vh] sm:max-w-6xl sm:rounded-2xl ucms-media-picker-panel">
                    {{-- Header --}}
                    <div class="flex items-start justify-between gap-3 border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:px-5">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900 dark:text-white" x-text="modalTitle"></h2>
                            <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400">
                                <span x-text="multiple ? 'Chọn một hoặc nhiều ảnh, rồi bấm Xác nhận.' : 'Chọn một ảnh, rồi bấm Xác nhận.'"></span>
                            </p>
                        </div>
                        <button type="button" @click="cancel()" class="rounded-lg p-2 text-gray-400 hover:bg-gray-100 hover:text-gray-700 dark:hover:bg-gray-800 dark:hover:text-gray-200" aria-label="Đóng">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z" clip-rule="evenodd"/></svg>
                        </button>
                    </div>

                    {{-- Toolbar --}}
                    <div class="border-b border-gray-200 px-4 py-3 dark:border-gray-700 sm:px-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center">
                            <div class="relative flex-1">
                                <span class="pointer-events-none absolute inset-y-0 left-3 flex items-center text-gray-400">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9 3.5a5.5 5.5 0 100 11 5.5 5.5 0 000-11zM2 9a7 7 0 1112.452 4.391l3.328 3.329a.75.75 0 11-1.06 1.06l-3.329-3.328A7 7 0 012 9z" clip-rule="evenodd"/></svg>
                                </span>
                                <input
                                    type="search"
                                    x-model.debounce.400ms="q"
                                    @input="load(1)"
                                    placeholder="Tìm theo tên, tiêu đề, chú thích…"
                                    class="w-full rounded-lg border-gray-300 py-2 pl-9 pr-3 text-sm shadow-sm focus:border-primary-500 focus:ring-primary-500 dark:border-gray-600 dark:bg-gray-800 dark:text-white"
                                    x-ref="searchInput"
                                    aria-label="Tìm ảnh"
                                >
                            </div>
                            <div class="flex items-center gap-2">
                                <span class="hidden text-xs text-gray-500 dark:text-gray-400 sm:inline" x-text="total ? (total + ' ảnh') : ''"></span>
                                <label x-show="canUpload" class="inline-flex cursor-pointer items-center gap-2 rounded-lg bg-primary-600 px-3 py-2 text-sm font-medium text-white shadow-sm hover:bg-primary-500">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4" viewBox="0 0 20 20" fill="currentColor"><path d="M9.25 13.25a.75.75 0 001.5 0V4.636l2.955 3.129a.75.75 0 001.09-1.03l-4.25-4.5a.75.75 0 00-1.09 0l-4.25 4.5a.75.75 0 101.09 1.03L9.25 4.636v8.614z"/><path d="M3.5 12.75a.75.75 0 00-1.5 0v2.5A2.75 2.75 0 004.75 18h10.5A2.75 2.75 0 0018 15.25v-2.5a.75.75 0 00-1.5 0v2.5c0 .69-.56 1.25-1.25 1.25H4.75c-.69 0-1.25-.56-1.25-1.25v-2.5z"/></svg>
                                    <span x-show="!uploading">Tải ảnh lên</span><span x-show="uploading">Đang tải…</span>
                                    <input type="file" class="hidden" multiple accept="image/png,image/jpeg,image/webp,image/gif" @change="uploadFiles($event)">
                                </label>
                            </div>
                        </div>

                        {{-- Folders --}}
                        <div class="mt-3 flex flex-wrap items-center gap-2" role="tablist" aria-label="Thư mục">
                            <span class="mr-1 text-xs font-medium text-gray-500 dark:text-gray-400">Thư mục:</span>
                            <button type="button" @click="folderId=null; load(1)"
                                :class="folderId===null ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                                class="rounded-full px-3 py-1.5 text-xs font-medium transition" :aria-selected="folderId===null">
                                Tất cả
                            </button>
                            <template x-for="folder in folders" :key="folder.id">
                                <button type="button" @click="folderId=folder.id; load(1)"
                                    :class="folderId===folder.id ? 'bg-primary-600 text-white shadow-sm' : 'bg-gray-100 text-gray-700 hover:bg-gray-200 dark:bg-gray-800 dark:text-gray-200 dark:hover:bg-gray-700'"
                                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-xs font-medium transition">
                                    <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 opacity-80" viewBox="0 0 20 20" fill="currentColor"><path d="M2 6a2 2 0 012-2h4l2 2h6a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                                    <span x-text="folder.name"></span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Body --}}
                    <div class="min-h-0 flex-1 overflow-y-auto bg-gray-50 p-4 dark:bg-gray-950/40 sm:p-5 ucms-media-picker-body">
                        {{-- Loading --}}
                        <div x-show="loading" class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5">
                            <template x-for="i in 10" :key="'sk'+i">
                                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white dark:border-gray-700 dark:bg-gray-900">
                                    <div class="aspect-square animate-pulse bg-gray-200 dark:bg-gray-700"></div>
                                    <div class="space-y-2 p-2.5">
                                        <div class="h-3 w-3/4 animate-pulse rounded bg-gray-200 dark:bg-gray-700"></div>
                                        <div class="h-2.5 w-1/2 animate-pulse rounded bg-gray-100 dark:bg-gray-800"></div>
                                    </div>
                                </div>
                            </template>
                        </div>

                        {{-- Empty --}}
                        <div x-show="!loading && items.length===0" class="flex flex-col items-center justify-center rounded-xl border-2 border-dashed border-gray-300 bg-white px-6 py-14 text-center dark:border-gray-700 dark:bg-gray-900">
                            <div class="flex h-14 w-14 items-center justify-center rounded-full bg-gray-100 text-gray-400 dark:bg-gray-800">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-7 w-7" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.5"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z"/></svg>
                            </div>
                            <p class="mt-4 text-sm font-medium text-gray-900 dark:text-white">Chưa có ảnh phù hợp</p>
                            <p class="mt-1 text-xs text-gray-500 dark:text-gray-400">Thử đổi thư mục/từ khóa, hoặc tải ảnh mới lên.</p>
                            <label x-show="canUpload" class="mt-4 inline-flex cursor-pointer items-center gap-2 rounded-lg bg-primary-600 px-3 py-2 text-sm font-medium text-white hover:bg-primary-500">
                                <span>Tải ảnh lên</span>
                                <input type="file" class="hidden" multiple accept="image/png,image/jpeg,image/webp,image/gif" @change="uploadFiles($event)">
                            </label>
                        </div>

                        {{-- Grid --}}
                        <div x-show="!loading && items.length>0" class="grid grid-cols-2 gap-4 sm:grid-cols-3 md:grid-cols-4 lg:grid-cols-5 ucms-media-picker-grid">
                            <template x-for="item in items" :key="item.id">
                                <button
                                    type="button"
                                    @click="toggle(item)"
                                    :aria-pressed="draft.includes(item.id)"
                                    :title="item.name"
                                    class="group relative overflow-hidden rounded-xl border-2 bg-white text-left shadow-sm transition focus:outline-none focus:ring-2 focus:ring-primary-500 dark:bg-gray-900"
                                    :class="draft.includes(item.id) ? 'border-primary-500 ring-2 ring-primary-500/30' : 'border-transparent ring-1 ring-gray-200 hover:ring-primary-300 dark:ring-gray-700 dark:hover:ring-primary-600'"
                                >
                                    <span class="relative block aspect-square overflow-hidden bg-gray-100 dark:bg-gray-800">
                                        <img x-show="item.thumb" :src="item.thumb" :alt="item.name" loading="lazy" class="h-full w-full object-cover transition duration-200 group-hover:scale-[1.02]" x-on:error="$el.style.display='none'; $el.nextElementSibling.style.display='flex'">
                                        <span x-show="!item.thumb" class="flex h-full w-full flex-col items-center justify-center gap-1 text-gray-400">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 15.75l5.159-5.159a2.25 2.25 0 013.182 0l5.159 5.159m-1.5-1.5l1.409-1.409a2.25 2.25 0 013.182 0l2.909 2.909M3.75 21h16.5A2.25 2.25 0 0022.5 18.75V5.25A2.25 2.25 0 0020.25 3H3.75A2.25 2.25 0 001.5 5.25v13.5A2.25 2.25 0 003.75 21z"/></svg>
                                            <span class="text-[10px]">Không có ảnh xem trước</span>
                                        </span>
                                        {{-- Selected overlay --}}
                                        <span x-show="draft.includes(item.id)" class="absolute inset-0 bg-primary-500/10"></span>
                                        <span x-show="draft.includes(item.id)" class="absolute right-2 top-2 flex h-6 w-6 items-center justify-center rounded-full bg-primary-600 text-white shadow">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M16.704 4.153a.75.75 0 01.143 1.052l-8 10.5a.75.75 0 01-1.127.075l-4.5-4.5a.75.75 0 011.06-1.06l3.894 3.893 7.48-9.817a.75.75 0 011.05-.143z" clip-rule="evenodd"/></svg>
                                        </span>
                                    </span>
                                    <span class="block px-2.5 py-2">
                                        <span class="block truncate text-xs font-medium text-gray-800 dark:text-gray-100" x-text="item.name"></span>
                                        <span class="mt-0.5 flex items-center gap-1 truncate text-[11px] text-gray-500 dark:text-gray-400">
                                            <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 shrink-0" viewBox="0 0 20 20" fill="currentColor"><path d="M2 6a2 2 0 012-2h4l2 2h6a2 2 0 012 2v6a2 2 0 01-2 2H4a2 2 0 01-2-2V6z"/></svg>
                                            <span class="truncate" x-text="item.folder_name || 'Thư mục gốc'"></span>
                                        </span>
                                    </span>
                                </button>
                            </template>
                        </div>
                    </div>

                    {{-- Footer --}}
                    <div class="border-t border-gray-200 bg-white px-4 py-3 dark:border-gray-700 dark:bg-gray-900 sm:px-5">
                        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                            <div class="flex items-center gap-2 text-xs text-gray-500 dark:text-gray-400">
                                <button type="button" class="inline-flex items-center rounded-lg border border-gray-300 px-2.5 py-1.5 font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800" :disabled="page<=1" @click="load(page-1)">← Trước</button>
                                <span class="min-w-[90px] text-center" x-text="(total ? ('Trang '+page+' / '+lastPage) : 'Trang 0 / 0')"></span>
                                <button type="button" class="inline-flex items-center rounded-lg border border-gray-300 px-2.5 py-1.5 font-medium text-gray-700 hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40 dark:border-gray-600 dark:text-gray-200 dark:hover:bg-gray-800" :disabled="page>=lastPage" @click="load(page+1)">Sau →</button>
                            </div>
                            <div class="flex flex-wrap items-center gap-2 sm:justify-end">
                                <span class="inline-flex items-center rounded-full bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-700 dark:bg-gray-800 dark:text-gray-200">
                                    <span x-text="draft.length"></span>&nbsp;đã chọn
                                </span>
                                <button type="button" x-show="draft.length > 0" @click="draft=[]" class="ucms-media-picker-clear">Bỏ chọn</button>
                                <button type="button" class="ucms-media-picker-cancel" @click="cancel()">Hủy</button>
                                <button type="button" class="ucms-media-picker-confirm" @click="confirm()">
                                    Xác nhận
                                </button>
                            </div>
                        </div>
                        <div x-show="uploadError" class="mt-3 rounded-lg border border-red-200 bg-red-50 px-3 py-2 text-xs text-red-700 dark:border-red-800 dark:bg-red-950/30 dark:text-red-300" x-text="uploadError"></div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>

<script>
    if (!window.mediaPicker) {
        window.mediaPicker = function (opts) {
            return {
                statePath: opts.statePath,
                fieldTitle: opts.fieldTitle,
                modalTitle: opts.modalTitle,
                multiple: !!opts.multiple,
                publicOnly: !!opts.publicOnly,
                canUpload: !!opts.canUpload,
                selected: opts.initialSelected || [],
                draft: [],
                openState: false,
                items: [], folders: [], folderId: null, q: '',
                page: 1, lastPage: 1, total: 0, loading: false,
                uploading: false, uploadError: '',
                init() {},
                csrf() {
                    var m = document.cookie.match(/(?:^|; )XSRF-TOKEN=([^;]*)/);
                    return m ? decodeURIComponent(m[1]) : '';
                },
                async load(page) {
                    this.loading = true;
                    try {
                        var params = new URLSearchParams({ page: page, per_page: 24 });
                        if (this.q) params.set('q', this.q);
                        if (this.folderId) params.set('folder_id', this.folderId);
                        if (this.publicOnly) params.set('public_only', '1');
                        var res = await fetch('/media-picker/search?' + params.toString(), {
                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                            credentials: 'same-origin',
                        });
                        if (!res.ok) throw new Error('search failed');
                        var json = await res.json();
                        this.items = json.data || [];
                        this.folders = json.folders || [];
                        this.canUpload = !!json.can_upload;
                        this.page = json.meta.current_page;
                        this.lastPage = json.meta.last_page;
                        this.total = json.meta.total;
                    } catch (e) {
                        this.items = []; this.total = 0;
                    } finally { this.loading = false; }
                },
                open() {
                    this.draft = [...this.selected];
                    this.uploadError = '';
                    this.openState = true;
                    this.load(1);
                    this.$nextTick(() => { if (this.$refs.searchInput) this.$refs.searchInput.focus(); });
                },
                cancel() {
                    // Editor state is untouched until confirm(): draft edits are discarded.
                    this.openState = false;
                    this.draft = [...this.selected];
                },
                async clear() {
                    this.selected = [];
                    this.draft = [];
                    if (this.$wire && typeof this.$wire.set === 'function') await this.$wire.set(this.statePath, this.multiple ? [] : null, true);
                    this.openState = false;
                },
                async confirm() {
                    var value = this.multiple ? [...this.draft] : (this.draft[0] ?? null);
                    if (this.$wire && typeof this.$wire.set === 'function') await this.$wire.set(this.statePath, value, true);
                    this.selected = [...this.draft];
                    this.openState = false;
                },
                toggle(item) {
                    if (this.multiple) {
                        var i = this.draft.indexOf(item.id);
                        if (i >= 0) this.draft.splice(i, 1); else this.draft.push(item.id);
                    } else {
                        this.draft = [item.id];
                    }
                },
                async uploadFiles(event) {
                    var files = Array.from(event.target.files || []);
                    if (!files.length) return;
                    this.uploading = true; this.uploadError = '';
                    try {
                        var form = new FormData();
                        files.forEach((f) => form.append('files[]', f));
                        if (this.folderId) form.append('folder_id', this.folderId);
                        var res = await fetch('/media-picker/upload', {
                            method: 'POST',
                            headers: { 'X-XSRF-TOKEN': this.csrf(), 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' },
                            credentials: 'same-origin',
                            body: form,
                        });
                        var json = await res.json().catch(() => ({}));
                        if (!res.ok) throw new Error((json.message || 'Tải lên thất bại'));
                        var createdIds = (json.created || []).map((c) => c.id);
                        if (createdIds.length) {
                            this.draft = this.multiple ? Array.from(new Set([...this.draft, ...createdIds])) : [createdIds[0]];
                        }
                        if (json.failed) this.uploadError = json.failed + ' file tải lên thất bại.';
                        await this.load(1);
                    } catch (e) {
                        this.uploadError = e.message || 'Tải lên thất bại.';
                    } finally {
                        this.uploading = false;
                        event.target.value = '';
                    }
                },
            };
        };
    }
</script>
