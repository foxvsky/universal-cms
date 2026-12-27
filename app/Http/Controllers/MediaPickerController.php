<?php
namespace App\Http\Controllers;
use App\Cms\Media\{MediaManager, MediaUrl};
use App\Models\{Media, MediaFolder};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class MediaPickerController {
    private function serialize(Media $m): array {
        return [
            'id' => $m->id,
            'name' => $m->name,
            'title' => $m->title,
            // Picker grids must only ever load thumbnails, never originals:
            // generate the admin-thumb variant on demand, otherwise placeholder (null).
            'thumb' => app(MediaUrl::class)->thumbnailUrl($m, 'admin-thumb', true),
            'folder_id' => $m->folder_id,
            'folder_name' => $m->folder?->name,
        ];
    }

    public function search(Request $request, MediaManager $manager) {
        $user = $request->user();
        abort_unless($user, 401);
        $data = $request->validate([
            'q' => 'nullable|string|max:100',
            'folder_id' => 'nullable|integer',
            'page' => 'nullable|integer|min:1',
            'per_page' => 'nullable|integer|min:1|max:48',
            'public_only' => 'nullable|boolean',
        ]);
        $paginator = $manager->searchForPickerPaginated(
            $user,
            $data['q'] ?? null,
            isset($data['folder_id']) && $data['folder_id'] !== '' ? (int)$data['folder_id'] : null,
            (int)($data['page'] ?? 1),
            (int)($data['per_page'] ?? 24),
            (bool)($data['public_only'] ?? false)
        );
        $folders = MediaFolder::query()
            ->when($user->role !== 'super_admin', fn($q) => $q->where(fn($w) => $w->whereNull('owner_id')->orWhere('owner_id', $user->id)))
            ->orderBy('name')->get(['id', 'name', 'parent_id'])
            ->map(fn($f) => ['id' => $f->id, 'name' => $f->name, 'parent_id' => $f->parent_id])->all();
        return response()->json([
            'data' => $paginator->getCollection()->map(fn($m) => $this->serialize($m))->all(),
            'folders' => $folders,
            'can_upload' => $user->allows('media.write'),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
                'per_page' => $paginator->perPage(),
            ],
        ])->header('Cache-Control', 'private, no-store');
    }

    public function upload(Request $request, MediaManager $manager) {
        $user = $request->user();
        abort_unless($user && $user->allows('media.write'), 403);
        $request->validate([
            'files' => 'required|array|min:1|max:10',
            'files.*' => 'file|mimes:jpg,jpeg,png,webp|max:20480',
            'folder_id' => 'nullable|integer',
        ]);
        $staged = [];
        $names = [];
        foreach ($request->file('files', []) as $file) {
            $ext = strtolower($file->getClientOriginalExtension() ?: 'png');
            $path = 'staged/' . $user->id . '/batch-' . \Illuminate\Support\Str::uuid() . '.' . $ext;
            $file->storeAs(dirname($path), basename($path), 'local');
            $staged[] = $path;
            $names[$path] = $file->getClientOriginalName();
        }
        $out = $manager->ingestMany(
            $user, $staged,
            $request->filled('folder_id') ? (int)$request->input('folder_id') : null,
            false, null, $names
        );
        $created = Media::with('folder')->whereIn('id', $out['created'])->get()
            ->map(fn($m) => $this->serialize($m))->all();
        return response()->json([
            'created' => $created,
            'failed' => $out['failed'],
            'results' => $out['results'],
        ])->header('Cache-Control', 'private, no-store');
    }
}
