<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Tabs --}}
        <div class="flex flex-wrap gap-2">
            <x-filament::button 
                :color="$activeTab === 'all' ? 'primary' : 'gray'"
                wire:click="setTab('all')"
                size="sm"
            >
                Semua
                <x-slot name="badge">{{ number_format($this->tabCounts['all']) }}</x-slot>
            </x-filament::button>
            
            <x-filament::button 
                :color="$activeTab === 'credit' ? 'danger' : 'gray'"
                wire:click="setTab('credit')"
                size="sm"
            >
                Credit
                <x-slot name="badge">{{ number_format($this->tabCounts['credit']) }}</x-slot>
            </x-filament::button>
            
            <x-filament::button 
                :color="$activeTab === 'cash' ? 'success' : 'gray'"
                wire:click="setTab('cash')"
                size="sm"
            >
                Cash
                <x-slot name="badge">{{ number_format($this->tabCounts['cash']) }}</x-slot>
            </x-filament::button>
            
            <x-filament::button 
                :color="$activeTab === 'over_limit' ? 'danger' : 'gray'"
                wire:click="setTab('over_limit')"
                size="sm"
            >
                Over Limit
                <x-slot name="badge">{{ number_format($this->tabCounts['over_limit']) }}</x-slot>
            </x-filament::button>
        </div>

        {{-- Search & Filters --}}
        <div class="flex flex-wrap items-end gap-4">
            {{-- Search --}}
            <div class="flex-1 min-w-[200px] max-w-md">
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1 block">Search</label>
                <x-filament::input.wrapper>
                    <x-filament::input 
                        type="text" 
                        wire:model.live.debounce.300ms="search"
                        placeholder="Retailer code or name..."
                    />
                </x-filament::input.wrapper>
            </div>
            
            {{-- Sort By --}}
            <div>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1 block">Sort By</label>
                <select wire:model.live="sortBy" class="border-gray-300 rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 py-2 px-3">
                    <option value="outstanding">Outstanding</option>
                    <option value="retailer_code">Retailer Code</option>
                    <option value="business_name">Nama Toko</option>
                    <option value="invoice_count">Jumlah Invoice</option>
                    <option value="credit_limit">Credit Limit</option>
                    <option value="sisa_limit">Sisa Limit</option>
                </select>
            </div>
            
            {{-- Sort Direction --}}
            <div>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1 block">Order</label>
                <select wire:model.live="sortDirection" class="border-gray-300 rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 py-2 px-3">
                    <option value="desc">Desc (Highest)</option>
                    <option value="asc">Asc (Lowest)</option>
                </select>
            </div>
            
            {{-- Min Outstanding --}}
            <div>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1 block">Min Outstanding</label>
                <x-filament::input.wrapper>
                    <x-filament::input 
                        type="number" 
                        wire:model.live.debounce.500ms="filterMinOutstanding"
                        placeholder="0"
                        class="w-32"
                    />
                </x-filament::input.wrapper>
            </div>
            
            {{-- Max Outstanding --}}
            <div>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1 block">Max Outstanding</label>
                <x-filament::input.wrapper>
                    <x-filament::input 
                        type="number" 
                        wire:model.live.debounce.500ms="filterMaxOutstanding"
                        placeholder="∞"
                        class="w-32"
                    />
                </x-filament::input.wrapper>
            </div>
            
            {{-- Per Page --}}
            <div>
                <label class="text-sm font-medium text-gray-700 dark:text-gray-300 mb-1 block">Per Page</label>
                <select wire:model.live="perPage" class="border-gray-300 rounded-lg text-sm dark:bg-gray-700 dark:border-gray-600 py-2 px-3">
                    <option value="10">10</option>
                    <option value="25">25</option>
                    <option value="50">50</option>
                    <option value="100">100</option>
                </select>
            </div>
            
            {{-- Clear Filters --}}
            @if($filterMinOutstanding !== '' || $filterMaxOutstanding !== '')
                <div>
                    <label class="text-sm font-medium text-transparent mb-1 block">Clear</label>
                    <x-filament::button 
                        wire:click="clearFilters"
                        color="gray"
                        size="sm"
                        icon="heroicon-o-x-mark"
                    >
                        Clear Filter
                    </x-filament::button>
                </div>
            @endif
        </div>

        {{-- Table --}}
        <x-filament::section>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="bg-gray-50 dark:bg-gray-800 text-left">
                        <tr>
                            <th class="px-4 py-3 font-medium">
                                <button wire:click="sort('retailer_code')" class="flex items-center gap-1 hover:text-primary-600">
                                    Retailer Code
                                    <x-dynamic-component :component="$this->getSortIcon('retailer_code')" class="w-4 h-4" />
                                </button>
                            </th>
                            <th class="px-4 py-3 font-medium">
                                <button wire:click="sort('business_name')" class="flex items-center gap-1 hover:text-primary-600">
                                    Nama Toko
                                    <x-dynamic-component :component="$this->getSortIcon('business_name')" class="w-4 h-4" />
                                </button>
                            </th>
                            <th class="px-4 py-3 font-medium text-center">Tipe</th>
                            <th class="px-4 py-3 font-medium text-center">
                                <button wire:click="sort('invoice_count')" class="flex items-center gap-1 hover:text-primary-600 mx-auto">
                                    Invoices
                                    <x-dynamic-component :component="$this->getSortIcon('invoice_count')" class="w-4 h-4" />
                                </button>
                            </th>
                            <th class="px-4 py-3 font-medium text-right">
                                <button wire:click="sort('outstanding')" class="flex items-center gap-1 hover:text-primary-600 ml-auto">
                                    Outstanding
                                    <x-dynamic-component :component="$this->getSortIcon('outstanding')" class="w-4 h-4" />
                                </button>
                            </th>
                            <th class="px-4 py-3 font-medium text-right">
                                <button wire:click="sort('credit_limit')" class="flex items-center gap-1 hover:text-primary-600 ml-auto">
                                    Credit Limit
                                    <x-dynamic-component :component="$this->getSortIcon('credit_limit')" class="w-4 h-4" />
                                </button>
                            </th>
                            <th class="px-4 py-3 font-medium text-right">
                                <button wire:click="sort('sisa_limit')" class="flex items-center gap-1 hover:text-primary-600 ml-auto">
                                    Sisa Limit
                                    <x-dynamic-component :component="$this->getSortIcon('sisa_limit')" class="w-4 h-4" />
                                </button>
                            </th>
                            <th class="px-4 py-3 font-medium text-center">Action</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                        @forelse ($this->customers as $customer)
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                <td class="px-4 py-3 font-medium">
                                    {{ $customer->inv_retailer_code }}
                                </td>
                                <td class="px-4 py-3" title="{{ $customer->business_name }}">
                                    {{ \Illuminate\Support\Str::limit($customer->business_name, 30) }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <x-filament::badge :color="match($customer->tipe_toko) {
                                        'Credit' => 'danger',
                                        'Cash' => 'success',
                                        'CASH/ TRANSFER' => 'info',
                                        default => 'gray',
                                    }">
                                        {{ $customer->tipe_toko }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <x-filament::badge color="gray">
                                        {{ number_format($customer->invoice_count) }}
                                    </x-filament::badge>
                                </td>
                                <td class="px-4 py-3 text-right font-bold text-danger-600">
                                    Rp {{ number_format($customer->outstanding, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right">
                                    Rp {{ number_format($customer->credit_limit ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-right {{ $customer->sisa_limit < 0 ? 'text-danger-600 font-bold' : 'text-success-600' }}">
                                    Rp {{ number_format($customer->sisa_limit ?? 0, 0, ',', '.') }}
                                </td>
                                <td class="px-4 py-3 text-center">
                                    <x-filament::button
                                        tag="a"
                                        href="{{ url('/admin/ar-customer-detail/' . $customer->inv_retailer_code) }}"
                                        size="xs"
                                        icon="heroicon-o-eye"
                                    >
                                        Detail
                                    </x-filament::button>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="8" class="px-4 py-8 text-center text-gray-500">
                                    No customers found
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            {{-- Pagination --}}
            <div class="mt-4">
                {{ $this->customers->links() }}
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
