<x-filament-panels::page>
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">All Workflows</h1>
        <p class="text-gray-600 dark:text-gray-400">Business process and workflow documentation across all modules.</p>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 mb-6">
        <div class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <input type="text"
                       wire:model.live="search"
                       placeholder="Search workflows..."
                       class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div class="w-full sm:w-48">
                <select wire:model.live="filterModule"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="">All Modules</option>
                    @foreach($this->getModules() as $module)
                        <option value="{{ $module }}">{{ $module }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Workflows List --}}
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
        @forelse($workflows as $workflow)
            <a href="{{ url('/developer/workflow-detail/' . $workflow->id) }}"
               class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-5 hover:shadow-lg hover:border-amber-500 transition-all duration-200 group">
                <div class="flex items-start justify-between mb-2">
                    <div>
                        <span class="text-xs font-mono text-gray-400 dark:text-gray-500">{{ $workflow->code }}</span>
                        <h3 class="font-medium text-gray-900 dark:text-white group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">
                            {{ $workflow->name }}
                        </h3>
                    </div>
                    <span class="px-2 py-0.5 text-xs rounded bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                        {{ $workflow->module }}
                    </span>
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
            <div class="col-span-3 text-center py-12">
                <x-heroicon-o-arrow-path class="w-12 h-12 mx-auto text-gray-400 mb-4" />
                <p class="text-gray-500 dark:text-gray-400">No workflows found</p>
            </div>
        @endforelse
    </div>

    <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
        Showing {{ $workflows->count() }} workflows
    </div>
</x-filament-panels::page>
