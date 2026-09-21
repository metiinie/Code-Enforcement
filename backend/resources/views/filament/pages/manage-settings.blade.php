<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}

        <div class="mt-6 flex items-center gap-3">
            <x-filament::button type="submit">
                {{ __('Save Settings') }}
            </x-filament::button>
            <x-filament::button color="gray" wire:click="fillForm">
                {{ __('Cancel / Reset') }}
            </x-filament::button>
        </div>
    </form>
</x-filament-panels::page>