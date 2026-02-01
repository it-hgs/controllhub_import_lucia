<x-filament-panels::page>
    {{-- Back Button & Header --}}
    <div class="mb-6">
        <a href="{{ url('/developer/dashboard') }}"
           class="inline-flex items-center text-sm text-gray-500 hover:text-gray-700 dark:text-gray-400 dark:hover:text-gray-200 mb-4">
            <x-heroicon-o-arrow-left class="w-4 h-4 mr-1" />
            Back to Dashboard
        </a>

        <div class="flex items-center gap-4">
            <div class="w-12 h-12 rounded-xl bg-{{ $this->getModuleColor() }}-500 flex items-center justify-center">
                <x-dynamic-component :component="$this->getModuleIcon()" class="w-6 h-6 text-white" />
            </div>
            <div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white">{{ $module }}</h1>
                <p class="text-sm text-gray-500 dark:text-gray-400">
                    {{ count($workflows) }} Workflows · {{ count($tables) }} Tables
                </p>
            </div>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-2 gap-8">
        {{-- Workflows Section --}}
        <div>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                <x-heroicon-o-arrow-path class="w-5 h-5 text-amber-500" />
                Workflows ({{ count($workflows) }})
            </h2>

            <div class="space-y-4">
                @forelse($workflows as $workflow)
                    <a href="{{ url('/developer/workflow-detail/' . $workflow->id) }}"
                       class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-lg hover:border-amber-500 dark:hover:border-amber-500 transition-all duration-200">
                        <div class="flex items-start justify-between mb-2">
                            <div>
                                <span class="text-xs font-mono text-gray-400 dark:text-gray-500">{{ $workflow->code }}</span>
                                <h3 class="font-medium text-gray-900 dark:text-white">{{ $workflow->name }}</h3>
                            </div>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 mb-3">
                            {{ $workflow->description }}
                        </p>
                        <div class="flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                            @if($workflow->steps)
                                <span class="flex items-center gap-1">
                                    <x-heroicon-o-list-bullet class="w-3.5 h-3.5" />
                                    {{ count($workflow->steps) }} Steps
                                </span>
                            @endif
                            @if($workflow->mermaid)
                                <span class="flex items-center gap-1">
                                    <x-heroicon-o-chart-bar class="w-3.5 h-3.5" />
                                    Flowchart
                                </span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-document class="w-12 h-12 mx-auto mb-2 opacity-50" />
                        <p>No workflows for this module</p>
                    </div>
                @endforelse
            </div>
        </div>

        {{-- Tables Section --}}
        <div>
            <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4 flex items-center gap-2">
                <x-heroicon-o-table-cells class="w-5 h-5 text-blue-500" />
                Tables ({{ count($tables) }})
            </h2>

            <div class="space-y-4">
                @forelse($tables as $table)
                    <a href="{{ url('/developer/table-detail/' . $table->id) }}"
                       class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 hover:shadow-lg hover:border-blue-500 dark:hover:border-blue-500 transition-all duration-200">
                        <div class="mb-2">
                            <h3 class="font-medium text-gray-900 dark:text-white font-mono text-sm">
                                {{ $table->table_name }}
                            </h3>
                        </div>
                        <p class="text-sm text-gray-600 dark:text-gray-400 line-clamp-2 mb-3">
                            {{ $table->description }}
                        </p>
                        <div class="flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                            @if($table->fields)
                                <span class="flex items-center gap-1">
                                    <x-heroicon-o-view-columns class="w-3.5 h-3.5" />
                                    {{ count($table->fields) }} Fields
                                </span>
                            @endif
                        </div>
                    </a>
                @empty
                    <div class="text-center py-8 text-gray-500 dark:text-gray-400">
                        <x-heroicon-o-table-cells class="w-12 h-12 mx-auto mb-2 opacity-50" />
                        <p>No table documentation for this module</p>
                    </div>
                @endforelse
            </div>
        </div>
    </div>
</x-filament-panels::page>
