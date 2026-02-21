<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Upload Form --}}
        <x-filament::section>
            <form wire:submit="upload">
                {{ $this->form }}
                
                <div class="mt-6 flex justify-end gap-3">
                    <x-filament::button
                        type="submit"
                        size="lg"
                        icon="heroicon-o-cloud-arrow-up"
                    >
                        Upload & Process
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Upload Result --}}
        @if($uploadResult)
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center gap-2">
                        <x-heroicon-o-check-circle class="w-6 h-6 text-success-500" />
                        <span>Import Result</span>
                    </div>
                </x-slot>
                
                <div class="grid grid-cols-1 md:grid-cols-4 gap-4">
                    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Batch ID</div>
                        <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ $uploadResult['batch_id'] }}</div>
                    </div>
                    
                    <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Total Records</div>
                        <div class="text-2xl font-bold text-gray-900 dark:text-white">{{ $uploadResult['total'] }}</div>
                    </div>
                    
                    <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                        <div class="text-sm text-blue-600 dark:text-blue-400">New Retailers</div>
                        <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">{{ $uploadResult['new'] }}</div>
                    </div>
                    
                    <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded-lg p-4">
                        <div class="text-sm text-yellow-600 dark:text-yellow-400">Updates</div>
                        <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">{{ $uploadResult['updates'] }}</div>
                    </div>
                </div>
                
                <div class="mt-6 flex justify-end gap-3">
                    <x-filament::button
                        href="{{ \App\Filament\Resources\CustomerImports\CustomerImportResource::getUrl('index', ['tableFilters' => ['import_batch_id' => ['value' => $uploadResult['batch_id']]]]) }}"
                        tag="a"
                        color="primary"
                        icon="heroicon-o-eye"
                    >
                        Review Imported Records
                    </x-filament::button>
                </div>
            </x-filament::section>
        @endif

        {{-- Quick Stats --}}
        <x-filament::section>
            <x-slot name="heading">
                Quick Stats
            </x-slot>
            
            <div class="grid grid-cols-1 md:grid-cols-5 gap-4">
                <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-gray-900 dark:text-white">
                        {{ \App\Models\CustomerImport::where('import_status', 'pending')->count() }}
                    </div>
                    <div class="text-sm text-gray-500 dark:text-gray-400">Pending</div>
                </div>
                
                <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-blue-600 dark:text-blue-400">
                        {{ \App\Models\CustomerImport::where('import_status', 'validated')->count() }}
                    </div>
                    <div class="text-sm text-blue-600 dark:text-blue-400">Validated</div>
                </div>
                
                <div class="bg-yellow-50 dark:bg-yellow-900/20 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-yellow-600 dark:text-yellow-400">
                        {{ \App\Models\CustomerImport::where('import_status', 'approved')->count() }}
                    </div>
                    <div class="text-sm text-yellow-600 dark:text-yellow-400">Approved</div>
                </div>
                
                <div class="bg-green-50 dark:bg-green-900/20 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-green-600 dark:text-green-400">
                        {{ \App\Models\CustomerImport::where('import_status', 'synced')->count() }}
                    </div>
                    <div class="text-sm text-green-600 dark:text-green-400">Synced</div>
                </div>
                
                <div class="bg-red-50 dark:bg-red-900/20 rounded-lg p-4 text-center">
                    <div class="text-2xl font-bold text-red-600 dark:text-red-400">
                        {{ \App\Models\CustomerImport::where('import_status', 'rejected')->count() }}
                    </div>
                    <div class="text-sm text-red-600 dark:text-red-400">Rejected</div>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
