<x-filament-panels::page>
    {{-- Stats Cards --}}
    <div class="grid grid-cols-2 md:grid-cols-4 gap-4 mb-8">
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center">
                    <x-heroicon-o-table-cells class="w-5 h-5 text-blue-600 dark:text-blue-400" />
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total_tables'] }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Tables</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center">
                    <x-heroicon-o-arrow-path class="w-5 h-5 text-amber-600 dark:text-amber-400" />
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total_workflows'] }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Workflows</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center">
                    <x-heroicon-o-light-bulb class="w-5 h-5 text-purple-600 dark:text-purple-400" />
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total_concepts'] }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">Concepts</p>
                </div>
            </div>
        </div>
        <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4">
            <div class="flex items-center gap-3">
                <div class="w-10 h-10 rounded-lg bg-green-100 dark:bg-green-900/30 flex items-center justify-center">
                    <x-heroicon-o-circle-stack class="w-5 h-5 text-green-600 dark:text-green-400" />
                </div>
                <div>
                    <p class="text-2xl font-bold text-gray-900 dark:text-white">{{ $stats['total_erds'] }}</p>
                    <p class="text-xs text-gray-500 dark:text-gray-400">ERD Diagrams</p>
                </div>
            </div>
        </div>
    </div>

    {{-- Module Cards Grid --}}
    <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Modules</h2>
    <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 mb-8">
        @forelse($modules as $module)
            <a href="{{ url('/developer/module/' . urlencode($module['name'])) }}"
               class="block bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6 hover:shadow-lg hover:border-amber-500 dark:hover:border-amber-500 transition-all duration-200 group">
                {{-- Icon --}}
                <div class="w-12 h-12 rounded-xl bg-{{ $module['color'] }}-100 dark:bg-{{ $module['color'] }}-900/30 flex items-center justify-center mb-4 group-hover:scale-105 transition-transform">
                    <x-dynamic-component :component="$module['icon']" class="w-6 h-6 text-{{ $module['color'] }}-600 dark:text-{{ $module['color'] }}-400" />
                </div>

                {{-- Title --}}
                <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-2 group-hover:text-amber-600 dark:group-hover:text-amber-400 transition-colors">
                    {{ $module['name'] }}
                </h3>

                {{-- Description --}}
                <p class="text-sm text-gray-600 dark:text-gray-400 mb-4 line-clamp-2">
                    {{ $module['description'] }}
                </p>

                {{-- Stats --}}
                <div class="flex items-center gap-4 text-xs text-gray-500 dark:text-gray-400">
                    <span class="flex items-center gap-1">
                        <x-heroicon-o-arrow-path class="w-4 h-4" />
                        {{ $module['workflow_count'] }} Workflows
                    </span>
                    <span class="flex items-center gap-1">
                        <x-heroicon-o-table-cells class="w-4 h-4" />
                        {{ $module['table_count'] }} Tables
                    </span>
                </div>
            </a>
        @empty
            <div class="col-span-3 text-center py-12">
                <x-heroicon-o-document class="w-12 h-12 mx-auto text-gray-400 mb-4" />
                <p class="text-gray-500 dark:text-gray-400">No documentation modules found.</p>
                <p class="text-sm text-gray-400 dark:text-gray-500 mt-1">Run the seeder to populate documentation data.</p>
            </div>
        @endforelse
    </div>

    {{-- Quick Links --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-6">
        <h2 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Quick Links</h2>
        <div class="grid grid-cols-2 sm:grid-cols-4 gap-4">
            <a href="{{ url('/developer/tables-list') }}"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-blue-100 dark:bg-blue-900/30 flex items-center justify-center mb-2">
                    <x-heroicon-o-table-cells class="w-6 h-6 text-blue-600 dark:text-blue-400" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">All Tables</span>
            </a>

            <a href="{{ url('/developer/workflows-list') }}"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-amber-100 dark:bg-amber-900/30 flex items-center justify-center mb-2">
                    <x-heroicon-o-arrow-path class="w-6 h-6 text-amber-600 dark:text-amber-400" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">All Workflows</span>
            </a>

            <a href="{{ url('/developer/concepts-list') }}"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-purple-100 dark:bg-purple-900/30 flex items-center justify-center mb-2">
                    <x-heroicon-o-light-bulb class="w-6 h-6 text-purple-600 dark:text-purple-400" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">Concepts</span>
            </a>

            <a href="{{ url('/developer/erds-list') }}"
               class="flex flex-col items-center p-4 rounded-xl bg-gray-50 dark:bg-gray-700/50 hover:bg-gray-100 dark:hover:bg-gray-700 transition-colors">
                <div class="w-12 h-12 rounded-xl bg-green-100 dark:bg-green-900/30 flex items-center justify-center mb-2">
                    <x-heroicon-o-circle-stack class="w-6 h-6 text-green-600 dark:text-green-400" />
                </div>
                <span class="text-xs font-medium text-gray-700 dark:text-gray-300 text-center">ERD Diagrams</span>
            </a>
        </div>
    </div>
</x-filament-panels::page>
