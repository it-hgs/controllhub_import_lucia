<div class="space-y-4">
    @if($info['last_sync_at'])
        <div class="grid grid-cols-2 gap-4">
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Last Sync</div>
                <div class="text-lg font-semibold text-gray-900 dark:text-white">
                    {{ $info['last_sync_ago'] }}
                </div>
                <div class="text-xs text-gray-400 mt-1">
                    {{ \Carbon\Carbon::parse($info['last_sync_at'])->format('Y-m-d H:i:s') }}
                </div>
            </div>
            
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Records Synced</div>
                <div class="text-lg font-semibold text-gray-900 dark:text-white">
                    {{ number_format($info['records_synced']) }}
                </div>
            </div>
            
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Duration</div>
                <div class="text-lg font-semibold text-gray-900 dark:text-white">
                    {{ $info['duration'] ?? 'N/A' }}
                </div>
            </div>
            
            <div class="bg-gray-50 dark:bg-gray-800 rounded-lg p-4">
                <div class="text-sm text-gray-500 dark:text-gray-400">Data Status</div>
                <div class="text-lg font-semibold {{ $info['is_stale'] ? 'text-amber-600' : 'text-green-600' }}">
                    {{ $info['is_stale'] ? '⚠️ Stale (>1 hour)' : '✅ Fresh' }}
                </div>
            </div>
        </div>
        
        @if($info['is_stale'])
            <div class="bg-amber-50 dark:bg-amber-900/20 border border-amber-200 dark:border-amber-700 rounded-lg p-4">
                <div class="flex items-center">
                    <x-heroicon-o-exclamation-triangle class="w-5 h-5 text-amber-500 mr-2"/>
                    <span class="text-amber-700 dark:text-amber-300">
                        Stock data may be outdated. Consider running a sync.
                    </span>
                </div>
            </div>
        @endif
    @else
        <div class="bg-red-50 dark:bg-red-900/20 border border-red-200 dark:border-red-700 rounded-lg p-4">
            <div class="flex items-center">
                <x-heroicon-o-x-circle class="w-5 h-5 text-red-500 mr-2"/>
                <span class="text-red-700 dark:text-red-300">
                    No sync has been performed yet. Run a sync to populate stock data.
                </span>
            </div>
        </div>
    @endif
</div>
