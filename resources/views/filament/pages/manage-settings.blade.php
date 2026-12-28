<x-filament-panels::page>
    <form wire:submit="save" class="space-y-6">
        {{ $this->form }}
        <div class="ucms-settings-savebar">
            <p class="ucms-settings-save-status" role="status">
                @if($hasUnsavedChanges)
                    <span>Có thay đổi chưa lưu · Lưu để áp dụng.</span>
                @else
                    <span>Mọi thay đổi đã được lưu.</span>
                @endif
            </p>
            <div class="ucms-settings-save-actions">
                <x-filament::button type="button" color="gray" icon="heroicon-o-arrow-uturn-left" wire:click="resetUnsavedChanges">Khôi phục bản đã lưu</x-filament::button>
                <x-filament::button type="submit" icon="heroicon-o-check">Lưu thay đổi</x-filament::button>
            </div>
        </div>
    </form>
</x-filament-panels::page>
