<div class="bg-gray-50 dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6">
    <div class="space-y-4">
        {{-- Calculation Breakdown --}}
        <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
            {{-- New Credit Limit --}}
            <div class="text-center p-4 bg-white dark:bg-gray-900 rounded-lg">
                <div class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">New Credit Limit</div>
                <div class="text-xl font-bold text-blue-600 dark:text-blue-400">
                    Rp {{ number_format($newLimit, 0, ',', '.') }}
                </div>
            </div>

            {{-- Outstanding --}}
            <div class="text-center p-4 bg-white dark:bg-gray-900 rounded-lg">
                <div class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">Current Outstanding</div>
                <div class="text-xl font-bold text-gray-600 dark:text-gray-300">
                    Rp {{ number_format($outstanding, 0, ',', '.') }}
                </div>
            </div>

            {{-- Remaining / Over Limit --}}
            <div class="text-center p-4 bg-white dark:bg-gray-900 rounded-lg">
                <div class="text-xs text-gray-500 dark:text-gray-400 uppercase tracking-wide mb-1">
                    {{ $remaining >= 0 ? 'Remaining Limit' : 'Over Limit' }}
                </div>
                <div class="text-xl font-bold {{ $color === 'success' ? 'text-green-600 dark:text-green-400' : 'text-red-600 dark:text-red-400' }}">
                    Rp {{ number_format(abs($remaining), 0, ',', '.') }}
                </div>
            </div>
        </div>

        {{-- Status Badge --}}
        <div class="flex items-center justify-center gap-3 pt-2">
            <x-filament::badge :color="$color" size="lg">
                @if($color === 'success')
                    <x-heroicon-o-check-circle class="w-4 h-4 mr-1 inline" />
                @else
                    <x-heroicon-o-exclamation-triangle class="w-4 h-4 mr-1 inline" />
                @endif
                {{ $status }}
            </x-filament::badge>
        </div>

        {{-- Formula Display --}}
        <div class="text-center text-sm text-gray-500 dark:text-gray-400 pt-2 border-t border-gray-200 dark:border-gray-700">
            <span class="font-mono">
                Credit Limit - Outstanding = {{ $remaining >= 0 ? 'Available' : 'Over Limit' }}
            </span>
        </div>
    </div>
</div>
