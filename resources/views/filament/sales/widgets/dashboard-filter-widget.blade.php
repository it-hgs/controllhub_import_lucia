<x-filament-widgets::widget>
    <x-filament::section>
        <div class="flex items-center gap-4">
            <div class="flex items-center gap-2 shrink-0">
                <x-heroicon-o-funnel class="w-5 h-5 text-gray-500 dark:text-gray-400" />
                <span class="text-sm font-medium text-gray-700 dark:text-gray-300">Filter Period</span>
            </div>
            
            <div class="flex-1">
                {{ $this->form }}
            </div>
            
            <div class="shrink-0">
                <x-filament::button
                    wire:click="applyFilter"
                    color="primary"
                    size="sm"
                    icon="heroicon-o-funnel"
                    wire:loading.attr="disabled"
                >
                    <span wire:loading.remove wire:target="applyFilter">Apply Filter</span>
                    <span wire:loading wire:target="applyFilter" class="flex items-center gap-2">
                        <svg class="w-4 h-4 animate-spin" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                            <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                            <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                        </svg>
                        Loading...
                    </span>
                </x-filament::button>
            </div>
        </div>
    </x-filament::section>
</x-filament-widgets::widget>
