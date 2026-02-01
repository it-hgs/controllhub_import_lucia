<div class="space-y-4">
    {{-- Customer Info Card --}}
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
        <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
            {{-- Retailer Code --}}
            <div>
                <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Retailer Code</div>
                <div class="text-lg font-semibold text-gray-900 dark:text-white">
                    {{ $record->code }}
                </div>
            </div>

            {{-- Business Name --}}
            <div>
                <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Business Name</div>
                <div class="text-lg font-semibold text-gray-900 dark:text-white">
                    {{ $record->business_name }}
                </div>
            </div>

            {{-- Store Type --}}
            <div>
                <div class="text-sm text-gray-500 dark:text-gray-400 mb-1">Store Type</div>
                <div>
                    <x-filament::badge :color="$record->isCreditStore() ? 'danger' : 'success'" size="lg">
                        {{ $record->store_type }}
                    </x-filament::badge>
                </div>
            </div>
        </div>
    </div>

    {{-- Current Status Card --}}
    <div class="grid grid-cols-1 md:grid-cols-2 gap-4">
        {{-- Current Credit Limit --}}
        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg border border-blue-200 dark:border-blue-800 p-6">
            <div class="flex items-center gap-3 mb-2">
                <x-heroicon-o-credit-card class="w-6 h-6 text-blue-600 dark:text-blue-400" />
                <div class="text-sm font-medium text-blue-900 dark:text-blue-100">Current Credit Limit</div>
            </div>
            <div class="text-2xl font-bold text-blue-700 dark:text-blue-300">
                Rp {{ $currentCreditLimit }}
            </div>
        </div>

        {{-- Current Outstanding --}}
        <div class="bg-red-50 dark:bg-red-900/20 rounded-lg border border-red-200 dark:border-red-800 p-6">
            <div class="flex items-center gap-3 mb-2">
                <x-heroicon-o-exclamation-triangle class="w-6 h-6 text-red-600 dark:text-red-400" />
                <div class="text-sm font-medium text-red-900 dark:text-red-100">Current Outstanding (AR)</div>
            </div>
            <div class="text-2xl font-bold text-red-700 dark:text-red-300">
                Rp {{ $currentOutstanding }}
            </div>
        </div>
    </div>
</div>
