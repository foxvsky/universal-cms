@php
    $initialIds = collect($selectedMedia ?? [])->pluck('id')->map(fn($v) => (int)$v)->values()->all();
@endphp
<div
    x-data="mediaPicker({
        statePath: @js($statePath),
        multiple: @js($isMultipleSelection),
        initialSelected: @js($initialIds),
        canUpload: @js($canUpload ?? false),
    })"
    x-init="init()"
    class="media-picker-field"
    data-media-picker
>
    <button
        type="button"
        @click="open()"
        class="fi-btn fi-btn-color-gray fi-size-md flex w-full items-center gap-2 justify-start"
        aria-haspopup="dialog"
    >
        @if(!empty($selectedMedia))
            <span class="flex items-center gap-1.5 overflow-hidden">
                @foreach($selectedMedia as $i => $media)
                    @if($i < 3)
                        @php($thumbSrc = app(\App\Cms\Media\MediaUrl::class)->thumbnailUrl($media, 'admin-thumb', false))
                        @if($thumbSrc)
                            <img src="{{ $thumbSrc }}" alt="" class="h-7 w-7 rounded object-cover" loading="lazy">
                        @else
                            <span class="flex h-7 w-7 items-center justify-center rounded bg-gray-200 text-[10px] text-gray-500 dark:bg-gray-700">IMG</span>
                        @endif
                    @endif
                @endforeach
                <span class="truncate text-sm">{{ collect($selectedMedia)->pluck('name')->implode(', ') }}</span>
            </span>
        @else
            <span class="text-sm text-gray-500">Chọn ảnh từ thư viện…</span>
        @endif
    </button>

    <template x-if="openState">
        <div class="fixed inset-0 z-[100] flex items-center justify-center p-4" role="dialog" aria-modal="true" aria-label="Chọn ảnh từ thư viện media">
            <div class="absolute inset-0 bg-black/60" @click="cancel()"></div>
            <div class="relative flex max-h-[90vh] w-[calc(100vw-2rem)] max-w-3xl flex-col overflow-hidden rounded-xl bg-white shadow-xl dark:bg-gray-900" @keydown.escape.window="cancel()">
                <div class="flex items-center gap-2 border-b border-gray-200 p-3 dark:border-gray-700">
                    <input
                        type="search"
                        x-model.debounce.400ms="q"
                        @input="load(1)"
                        placeholder="Tìm theo tên, tiêu đề, chú thích…"
                        class="w-full rounded-lg border-gray-300 text-sm dark:border-gray-600 dark:bg-gray-800"
                        x-ref="searchInput"
                        aria-label="Tìm ảnh"
                    >
                    <label x-show="canUpload" class="fi-btn fi-btn-color-gray fi-size-sm shrink-0 cursor-pointer">
                        <span x-show="!uploading">Tải lên</span><span x-show="uploading">Đang tải…</span>
                        <input type="file" class="hidden" multiple accept="image/png,image/jpeg,image/webp" @change="uploadFiles($event)">
                    </label>
                </div>

                <div class="flex flex-wrap gap-1.5 border-b border-gray-200 px-3 py-2 dark:border-gray-700" role="tablist" aria-label="Thư mục">
                    <button type="button" @click="folderId=null; load(1)" :class="folderId===null ? 'fi-btn-color-primary' : 'fi-btn-color-gray'" class="fi-btn fi-size-xs" :aria-selected="folderId===null">Tất cả</button>
                    <template x-for="folder in folders" :key="folder.id">
                        <button type="button" @click="folderId=folder.id; load(1)" :class="folderId===folder.id ? 'fi-btn-color-primary' : 'fi-btn-color-gray'" class="fi-btn fi-size-xs" x-text="folder.name"></button>
                    </template>
                </div>

                <div class="min-h-48 flex-1 overflow-y-auto p-3">
                    <div x-show="loading" class="py-10 text-center text-sm text-gray-500">Đang tải…</div>
                    <div x-show="!loading && items.length===0" class="py-10 text-center text-sm text-gray-500">Chưa có ảnh nào. Hãy tải lên ảnh đầu tiên.</div>
                    <div x-show="!loading && items.length>0" class="grid grid-cols-2 gap-3 sm:grid-cols-3 md:grid-cols-4">
                        <template x-for="item in items" :key="item.id">
                            <button
                                type="button"
                                @click="toggle(item)"
                                :aria-pressed="draft.includes(item.id)"
                                class="group overflow-hidden rounded-lg border text-left focus:outline-none focus:ring-2 focus:ring-primary-500"
                                :class="draft.includes(item.id) ? 'border-primary-500 ring-2 ring-primary-500' : 'border-gray-200 dark:border-gray-700'"
                            >
                                <span class="block aspect-square bg-gray-100 dark:bg-gray-800">
                                    <img x-show="item.thumb" :src="item.thumb" :alt="item.name" loading="lazy" class="h-full w-full object-cover" x-on:error="$el.style.display='none'">
                                    <span x-show="!item.thumb" class="flex h-full items-center justify-center text-xs text-gray-400">Không có ảnh xem trước</span>
                                </span>
                                <span class="block truncate px-2 py-1 text-xs" x-text="item.name"></span>
                                <span class="block truncate px-2 pb-1 text-[11px] text-gray-400" x-text="item.folder_name || 'Thư mục gốc'"></span>
                                <span x-show="draft.includes(item.id)" class="block px-2 pb-1 text-[11px] font-medium text-primary-600">✓ Đã chọn</span>
                            </button>
                        </template>
                    </div>
                </div>

                <div class="flex flex-wrap items-center gap-2 border-t border-gray-200 px-3 py-2 dark:border-gray-700">
                    <button type="button" class="fi-btn fi-btn-color-gray fi-size-sm" :disabled="page<=1" @click="load(page-1)">Trước</button>
                    <span class="text-xs text-gray-500" x-text="(total ? ('Trang '+page+'/'+lastPage+' · '+total+' ảnh') : '')"></span>
                    <button type="button" class="fi-btn fi-btn-color-gray fi-size-sm" :disabled="page>=lastPage" @click="load(page+1)">Sau</button>
                    <span class="ms-auto text-xs text-gray-500" x-text="draft.length + ' đã chọn'"></span>
                    <button type="button" class="fi-btn fi-btn-color-gray fi-size-sm" @click="cancel()">Hủy</button>
                    <button type="button" class="fi-btn fi-btn-color-primary fi-size-sm" @click="confirm()">Xác nhận</button>
                </div>
                <div x-show="uploadError" class="border-t border-red-200 px-3 py-2 text-xs text-red-600" x-text="uploadError"></div>
            </div>
        </div>
    </template>
</div>

<script>
    if (!window.mediaPicker) {
        window.mediaPicker = function (opts) {
            return {
                statePath: opts.statePath,
                multiple: !!opts.multiple,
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
                confirm() {
                    var value = this.multiple ? [...this.draft] : (this.draft[0] ?? null);
                    if (this.$wire && typeof this.$wire.set === 'function') this.$wire.set(this.statePath, value);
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
