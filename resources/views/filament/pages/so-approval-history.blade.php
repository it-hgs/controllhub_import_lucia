<div class="space-y-4">
    @forelse($histories as $history)
        <div class="flex items-start gap-4 p-4 bg-gray-50 dark:bg-gray-800 rounded-lg">
            <div class="flex-shrink-0">
                @php
                    $iconClass = match($history->action_type) {
                        'CREATE' => 'heroicon-o-plus-circle text-blue-500',
                        'SUBMIT' => 'heroicon-o-paper-airplane text-purple-500',
                        'APPROVE' => 'heroicon-o-check-circle text-green-500',
                        'REJECT' => 'heroicon-o-x-circle text-red-500',
                        'CANCEL' => 'heroicon-o-no-symbol text-gray-500',
                        'ESCALATE' => 'heroicon-o-arrow-up-circle text-orange-500',
                        'COMMENT' => 'heroicon-o-chat-bubble-left text-blue-400',
                        default => 'heroicon-o-information-circle text-gray-400',
                    };
                @endphp
                <x-dynamic-component :component="$iconClass" class="w-6 h-6" />
            </div>
            <div class="flex-1 min-w-0">
                <div class="flex items-center justify-between">
                    <p class="text-sm font-medium text-gray-900 dark:text-gray-100">
                        {{ str_replace('_', ' ', $history->action_type) }}
                        @if($history->level)
                            <span class="text-xs text-gray-500">(Level {{ $history->level }})</span>
                        @endif
                    </p>
                    <span class="text-xs text-gray-500 dark:text-gray-400">
                        {{ $history->created_at->format('d M Y H:i') }}
                    </span>
                </div>
                <p class="text-sm text-gray-600 dark:text-gray-300">
                    By: {{ $history->user_name ?? 'System' }}
                </p>
                @if($history->old_status && $history->new_status)
                    <p class="text-xs text-gray-500 dark:text-gray-400 mt-1">
                        {{ str_replace('_', ' ', $history->old_status) }} → {{ str_replace('_', ' ', $history->new_status) }}
                    </p>
                @endif
                @if($history->notes)
                    <p class="text-sm text-gray-700 dark:text-gray-200 mt-2 p-2 bg-white dark:bg-gray-700 rounded">
                        {{ $history->notes }}
                    </p>
                @endif
            </div>
        </div>
    @empty
        <div class="text-center py-8 text-gray-500">
            <x-heroicon-o-clock class="w-12 h-12 mx-auto mb-2 opacity-50" />
            <p>No history records found.</p>
        </div>
    @endforelse
</div>
