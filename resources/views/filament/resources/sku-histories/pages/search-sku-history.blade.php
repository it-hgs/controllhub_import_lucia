<x-filament-panels::page>
    <form wire:submit="save">
        {{ $this->form }}
        
        @if($bkbCode)
            <div class="mt-6">
                @include('filament.resources.sku-histories.components.sku-history-tree', ['getState' => fn() => $bkbCode])
            </div>
        @endif
    </form>
</x-filament-panels::page>
