<x-filament-widgets::widget>
    <div wire:poll.3s="checkActiveImport">
        @if ($this->activeImport)
            <x-filament::section>
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2">
                        @if ($this->activeImport->completed_at)
                            <x-filament::icon icon="heroicon-m-check-circle" class="h-5 w-5 text-success-500" />
                            <span class="font-bold text-success-600">Import Selesai</span>
                        @else
                            <x-filament::loading-indicator class="h-5 w-5 text-primary-500" />
                            <span class="font-bold text-primary-600">Importing Sales Order...</span>
                        @endif
                    </div>
                    <span class="text-sm text-gray-500">
                        {{ number_format($this->activeImport->processed_rows) }} /
                        {{ number_format($this->activeImport->total_rows) }} Rows ({{ $this->getProgressPercentage() }}%)
                    </span>
                </div>

                <!-- Progress Bar -->
                <div class="w-full bg-gray-200 rounded-full h-4 dark:bg-gray-700 overflow-hidden relative">
                    <div class="h-4 rounded-full transition-all duration-500 ease-out flex items-center justify-center text-xs text-white font-bold {{ $this->activeImport->completed_at ? 'bg-success-600' : 'bg-primary-600' }}"
                        style="width: {{ $this->getProgressPercentage() }}%">
                    </div>
                </div>

                <div class="mt-2 text-xs text-gray-400">
                    File: {{ $this->activeImport->file_name }}
                    @if ($this->activeImport->successful_rows > 0)
                        | Berhasil: {{ number_format($this->activeImport->successful_rows) }}
                    @endif
                    @if ($this->activeImport->getFailedRowsCount() > 0)
                        | <span class="text-danger-500">Gagal:
                            {{ number_format($this->activeImport->getFailedRowsCount()) }}</span>
                    @endif
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-widgets::widget>