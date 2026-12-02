<x-filament-panels::page>
    <form wire:submit="save" style="display:flex;flex-direction:column;gap:1rem;max-width:36rem">
        {{ $this->form }}
        <div>
            <x-filament::button type="submit" icon="heroicon-m-check">Simpan Password</x-filament::button>
        </div>
    </form>
</x-filament-panels::page>
