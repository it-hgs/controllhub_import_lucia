<x-filament-widgets::widget>
    <div wire:poll.1s="updateProgress">
        @if ($this->exportKey && ($this->isExporting() || $this->isCompleted() || $this->isFailed()))
            <x-filament::section>
                <div class="flex items-center justify-between mb-2">
                    <div class="flex items-center gap-2">
                        @if ($this->isCompleted())
                            <x-filament::icon icon="heroicon-m-check-circle" class="h-5 w-5 text-success-500" />
                            <span class="font-bold text-success-600">Export Selesai</span>
                        @elseif ($this->isFailed())
                            <x-filament::icon icon="heroicon-m-x-circle" class="h-5 w-5 text-danger-500" />
                            <span class="font-bold text-danger-600">Export Gagal</span>
                        @else
                            <x-filament::loading-indicator class="h-5 w-5 text-primary-500" />
                            <span class="font-bold text-primary-600">Exporting SKU History CSV...</span>
                        @endif
                    </div>
                    <div class="flex items-center gap-3">
                        <div class="text-right">
                            <span class="text-sm text-gray-500">
                                {{ $this->getProgressPercentage() }}% Complete
                            </span>
                        </div>
                        @if ($this->isCompleted() || $this->isFailed())
                            <button 
                                wire:click="hideWidget" 
                                class="text-gray-400 hover:text-gray-600 dark:hover:text-gray-300 transition"
                                title="Sembunyikan"
                            >
                                <x-filament::icon icon="heroicon-m-x-mark" class="h-5 w-5" />
                            </button>
                        @endif
                    </div>
                </div>

                <!-- Progress Bar -->
                <div class="w-full bg-gray-200 rounded-full h-4 dark:bg-gray-700 overflow-hidden relative">
                    <div 
                        class="h-4 rounded-full transition-all duration-500 ease-out {{ $this->isCompleted() ? 'bg-success-600' : ($this->isFailed() ? 'bg-danger-600' : 'bg-gradient-to-r from-primary-500 to-primary-600') }}"
                        style="width: {{ $this->getProgressPercentage() }}%"
                    >
                        @if ($this->isExporting())
                            <!-- Animated shine effect for active export -->
                            <div class="absolute inset-0 bg-gradient-to-r from-transparent via-white to-transparent opacity-30 animate-pulse"></div>
                        @endif
                    </div>
                </div>

                <div class="mt-2 text-sm text-gray-600 dark:text-gray-400 flex items-center justify-between">
                    <span class="flex items-center gap-2">
                        @if ($this->isExporting())
                            <x-filament::loading-indicator class="h-4 w-4" />
                        @endif
                        {{ $this->message }}
                    </span>
                    @if ($this->isExporting())
                        <span class="text-xs text-gray-400 italic">
                            Export berjalan di background, Anda bisa meninggalkan halaman ini
                        </span>
                    @endif
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-widgets::widget>
