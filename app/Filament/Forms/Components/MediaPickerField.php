<?php
namespace App\Filament\Forms\Components;
use Filament\Forms\Components\Field;
use App\Models\Media;
class MediaPickerField extends Field {
    protected string $view = 'filament.forms.media-picker';
    protected bool $multiple = false;
    public function multiple(bool $condition = true): static { $this->multiple = $condition; return $this; }
    public function isMultiple(): bool { return $this->multiple; }
    public function getViewData(): array {
        $state = $this->getState();
        $ids = $this->multiple ? (array)($state ?? []) : array_filter([$state]);
        $selected = [];
        if ($ids) {
            $user = auth()->user();
            $selected = Media::with('folder')->whereIn('id', $ids)->get()
                ->filter(fn($m) => !$m->is_private || ($user && ($user->role === 'super_admin' || (int)$m->owner_id === (int)$user->id)))
                ->values()->all();
        }
        return array_merge(parent::getViewData(), [
            'statePath' => $this->getStatePath(),
            'isMultipleSelection' => $this->multiple,
            'selectedMedia' => $selected,
            'canUpload' => (bool)(auth()->user()?->allows('media.write')),
        ]);
    }
}
