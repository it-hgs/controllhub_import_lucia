@php $record = $this->record; @endphp
<x-filament-panels::page>
    {{-- Back Button & Header --}}
    <div class="mb-6">
        <a href="{{ url('/developer/module/' . urlencode($record->module ?? '')) }}"
           class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 mb-4">
            <x-heroicon-o-arrow-left class="w-4 h-4 mr-1" />
            Back to {{ $record->module ?? 'Module' }}
        </a>

        <div class="flex items-start gap-4">
            <div class="w-12 h-12 rounded-xl bg-blue-500 flex items-center justify-center">
                <x-heroicon-o-table-cells class="w-6 h-6 text-white" />
            </div>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white font-mono">{{ $record->table_name ?? 'Table' }}</h1>
                <p class="mt-2 text-gray-600 dark:text-gray-400">{{ $record->description ?? '' }}</p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        {{-- Left Column: Fields --}}
        <div class="lg:col-span-2 space-y-6">
            {{-- Fields Section --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                    <x-heroicon-o-view-columns class="w-5 h-5 text-blue-500" />
                    Fields ({{ count($record->fields ?? []) }})
                </h2>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm">
                        <thead>
                            <tr class="border-b border-gray-200 dark:border-gray-700">
                                <th class="text-left py-2 px-3 font-medium text-gray-500 dark:text-gray-400">Field</th>
                                <th class="text-left py-2 px-3 font-medium text-gray-500 dark:text-gray-400">Type</th>
                                <th class="text-left py-2 px-3 font-medium text-gray-500 dark:text-gray-400">Nullable</th>
                                <th class="text-left py-2 px-3 font-medium text-gray-500 dark:text-gray-400">Description</th>
                                <th class="text-left py-2 px-3 font-medium text-gray-500 dark:text-gray-400">Relation</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                            @forelse($record->fields ?? [] as $fieldName => $field)
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                                    <td class="py-2 px-3 align-top">
                                        <code class="text-xs font-mono text-blue-600 dark:text-blue-400 font-bold">{{ $fieldName }}</code>
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        <span class="text-xs font-mono text-purple-600 dark:text-purple-400">{{ $field['type'] ?? '-' }}</span>
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        @if(isset($field['nullable']) && $field['nullable'])
                                            <span class="px-1.5 py-0.5 text-[10px] uppercase font-bold tracking-wider rounded bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                                NULL
                                            </span>
                                        @else
                                            <span class="px-1.5 py-0.5 text-[10px] uppercase font-bold tracking-wider rounded bg-red-100 text-red-600 dark:bg-red-900/30 dark:text-red-400">
                                                NOT NULL
                                            </span>
                                        @endif
                                    </td>
                                    <td class="py-2 px-3 text-sm text-gray-600 dark:text-gray-400 align-top">
                                        {{ $field['description'] ?? '-' }}
                                    </td>
                                    <td class="py-2 px-3 align-top">
                                        @if(isset($field['relation']))
                                            <span class="text-xs font-mono text-green-600 dark:text-green-400">
                                                → {{ $field['relation'] }}
                                            </span>
                                        @else
                                            -
                                        @endif
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="5" class="py-4 text-center text-gray-500">No field documentation</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>

            {{-- Usage/Notes Section --}}
            @if($record->usage ?? false)
                <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                        <x-heroicon-o-document-text class="w-5 h-5 text-amber-500" />
                        Usage Notes
                    </h2>
                    <div class="prose dark:prose-invert max-w-none">
                        {!! nl2br(e($record->usage)) !!}
                    </div>
                </div>
            @endif
        </div>

        {{-- Right Column: Metadata --}}
        <div class="space-y-6">
            {{-- Info Card --}}
            <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
                <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Info</h2>
                <dl class="space-y-3 text-sm">
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Module</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ $record->module ?? '-' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Connection</dt>
                        <dd class="font-medium text-gray-900 dark:text-white font-mono text-xs">{{ $record->connection ?? 'mysql' }}</dd>
                    </div>
                    <div>
                        <dt class="text-gray-500 dark:text-gray-400">Total Fields</dt>
                        <dd class="font-medium text-gray-900 dark:text-white">{{ count($record->fields ?? []) }}</dd>
                    </div>
                </dl>
            </div>
        </div>
    </div>
</x-filament-panels::page>
