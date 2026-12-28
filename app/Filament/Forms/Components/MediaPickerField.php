<?php
namespace App\Filament\Forms\Components;
use Filament\Forms\Components\Field;
use App\Models\Media;
class MediaPickerField extends Field {
    protected string $view = 'filament.forms.media-picker';
    protected bool $multiple = false;
    protected bool $publicOnly = false;
    protected ?string $modalTitle = null;
    public function multiple(bool $condition = true): static { $this->multiple = $condition; return $this; }
    public function isMultiple(): bool { return $this->multiple; }
    public function publicOnly(bool $condition = true): static { $this->publicOnly = $condition; return $this; }
    public function isPublicOnly(): bool { return $this->publicOnly; }
    public function mediaPickerTitle(string $title): static { $this->modalTitle = $title; return $this; }
    public function getViewData(): array {
        $state = $this->getState();
        $ids = $this->multiple ? (array)($state ?? []) : array_filter([$state]);
        $selected = [];
        if ($ids) {
            $user = auth()->user();
            $selected = Media::with('folder')->whereIn('id', $ids)->get()
                ->filter(fn($m) => $this->publicOnly ? !$m->is_private : (!$m->is_private || ($user && ($user->role === 'super_admin' || (int)$m->owner_id === (int)$user->id))))
                ->values()->all();
        }
        return array_merge(parent::getViewData(), [
            'statePath' => $this->getStatePath(),
            'isMultipleSelection' => $this->multiple,
            'publicOnly' => $this->publicOnly,
            'fieldTitle' => (string) ($this->getLabel() ?? 'Chọn ảnh'),
            'modalTitle' => $this->modalTitle ?? 'Thư viện media',
            'selectedMedia' => $selected,
            'canUpload' => (bool)(auth()->user()?->allows('media.write')),
        ]);
    }
}
