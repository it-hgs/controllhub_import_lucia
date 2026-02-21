<x-filament-panels::page>
    {{-- Header --}}
    <div class="mb-6">
        <h1 class="text-2xl font-bold text-gray-900 dark:text-white">All Tables</h1>
        <p class="text-gray-600 dark:text-gray-400">Database table documentation across all modules.</p>
    </div>

    {{-- Filters --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 p-4 mb-6">
        <div class="flex flex-col sm:flex-row gap-4">
            <div class="flex-1">
                <input type="text"
                       wire:model.live="search"
                       placeholder="Search tables..."
                       class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:border-amber-500 focus:ring-amber-500">
            </div>
            <div class="w-full sm:w-48">
                <select wire:model.live="filterConnection"
                        class="w-full rounded-lg border-gray-300 dark:border-gray-600 dark:bg-gray-700 dark:text-white text-sm focus:border-amber-500 focus:ring-amber-500">
                    <option value="">All Connections</option>
                    @foreach($this->getConnections() as $connection)
                        <option value="{{ $connection }}">{{ $connection }}</option>
                    @endforeach
                </select>
            </div>
        </div>
    </div>

    {{-- Tables List --}}
    <div class="bg-white dark:bg-gray-800 rounded-xl border border-gray-200 dark:border-gray-700 overflow-hidden">
        <table class="w-full text-sm">
            <thead>
                <tr class="border-b border-gray-200 dark:border-gray-700 bg-gray-50 dark:bg-gray-700/50">
                    <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Table Name</th>
                    <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Connection</th>
                    <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Fields</th>
                    <th class="text-left py-3 px-4 font-medium text-gray-500 dark:text-gray-400">Purpose</th>
                    <th class="py-3 px-4"></th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-gray-700">
                @forelse($tables as $table)
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700/50">
                        <td class="py-3 px-4">
                            <code class="text-xs font-mono text-blue-600 dark:text-blue-400 font-bold">{{ $table->table_name }}</code>
                        </td>
                        <td class="py-3 px-4">
                            <span class="px-2 py-0.5 text-xs rounded bg-gray-100 text-gray-600 dark:bg-gray-700 dark:text-gray-400">
                                {{ $table->connection }}
                            </span>
                        </td>
                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400">
                            {{ count($table->fields ?? []) }}
                        </td>
                        <td class="py-3 px-4 text-gray-600 dark:text-gray-400 max-w-xs truncate">
                            {{ $table->purpose }}
                        </td>
                        <td class="py-3 px-4 text-right">
                            <a href="{{ url('/developer/table-detail/' . $table->id) }}"
                               class="text-amber-600 hover:text-amber-700 dark:text-amber-400 dark:hover:text-amber-300 text-xs font-medium">
                                View →
                            </a>
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="py-8 text-center text-gray-500 dark:text-gray-400">
                            <x-heroicon-o-table-cells class="w-8 h-8 mx-auto mb-2 opacity-50" />
                            No tables found
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div class="mt-4 text-sm text-gray-500 dark:text-gray-400">
        Showing {{ $tables->count() }} tables
    </div>
</x-filament-panels::page>
