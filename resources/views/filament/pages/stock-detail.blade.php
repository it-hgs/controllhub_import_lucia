<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Info Section --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="fi-section-header flex items-center justify-between gap-3 px-6 py-4">
                <div class="flex items-center gap-3">
                    <x-heroicon-o-cube class="w-6 h-6 text-primary-500" />
                    <h3 class="text-lg font-semibold text-gray-950 dark:text-white">Informasi Stock</h3>
                </div>
                <x-filament::button
                    tag="a"
                    href="{{ route('filament.admin.pages.stock-rack-detail', ['sku' => $sku, 'area' => $area]) }}"
                    color="success"
                    size="sm"
                    icon="heroicon-o-queue-list"
                >
                    Lihat Stock per Rack
                </x-filament::button>
            </div>
            
            <div class="fi-section-content px-6 pb-6">
                <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">SKU Code</div>
                        <div class="text-lg font-bold text-gray-900 dark:text-white">{{ $stockData->product_code ?? $sku }}</div>
                    </div>
                    
                    <div class="md:col-span-2">
                        <div class="text-sm text-gray-500 dark:text-gray-400">Nama Produk</div>
                        <div class="text-lg font-semibold text-gray-900 dark:text-white">{{ $product->sku_description ?? 'Unknown Product' }}</div>
                    </div>
                    
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Area</div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-blue-100 text-blue-800 dark:bg-blue-900 dark:text-blue-200">
                            {{ $stockData->area_name ?? '-' }}
                        </span>
                    </div>
                    
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Area Code</div>
                        <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-200">
                            {{ $stockData->area_code ?? $area }}
                        </span>
                    </div>
                    
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Last Update</div>
                        <div class="text-gray-900 dark:text-white">
                            @if($stockData?->last_updated)
                                {{ \Carbon\Carbon::parse($stockData->last_updated)->format('d/m/Y H:i') }}
                            @else
                                -
                            @endif
                        </div>
                    </div>
                    
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Current Stock</div>
                        <div class="text-2xl font-bold text-primary-600 dark:text-primary-400">
                            {{ number_format($stockData->current_stock ?? 0, 0, ',', '.') }}
                        </div>
                    </div>
                    
                    <div>
                        <div class="text-sm text-gray-500 dark:text-gray-400">Jumlah Rak</div>
                        <div class="text-xl font-semibold text-gray-900 dark:text-white">
                            {{ $stockData->rack_count ?? 0 }} rak
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        {{-- Movement History --}}
        <div class="fi-section rounded-xl bg-white shadow-sm ring-1 ring-gray-950/5 dark:bg-gray-900 dark:ring-white/10">
            <div class="fi-section-header flex items-center gap-3 px-6 py-4">
                <x-heroicon-o-arrow-path class="w-6 h-6 text-primary-500" />
                <h3 class="text-lg font-semibold text-gray-950 dark:text-white">Riwayat Mutasi Stock</h3>
                <span class="text-sm text-gray-500 dark:text-gray-400">50 transaksi terakhir</span>
            </div>
            
            <div class="fi-section-content px-6 pb-6">
                @php
                    $movements = $this->getRecentMovements();
                    
                    $typeColors = [
                        'STOCK_IN' => 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300',
                        'STOCK_OUT' => 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300',
                        'RETURN' => 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300',
                        'ADJUSTMENT' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300',
                        'TRANSIT' => 'bg-amber-100 text-amber-700 dark:bg-amber-900 dark:text-amber-300',
                        'RACK_TRANSFER' => 'bg-purple-100 text-purple-700 dark:bg-purple-900 dark:text-purple-300',
                        'OTHER' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
                    ];
                    
                    $typeLabels = [
                        'STOCK_IN' => '📥 Masuk',
                        'STOCK_OUT' => '📤 Keluar',
                        'RETURN' => '🔄 Retur',
                        'ADJUSTMENT' => '⚖️ Adjustment',
                        'TRANSIT' => '🚚 Transit',
                        'RACK_TRANSFER' => '🔀 Pindah Rak',
                        'OTHER' => '📝 Lainnya',
                    ];
                @endphp
                
                @if($movements->count() > 0)
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm border-collapse">
                            <thead>
                                <tr class="bg-gray-100 dark:bg-gray-700">
                                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left">Tanggal</th>
                                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center">Tipe</th>
                                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left">Rak</th>
                                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right">Qty In</th>
                                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right">Qty Out</th>
                                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right">Stock Akhir</th>
                                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left">Exp Date In</th>
                                    <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left">Referensi</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($movements as $mov)
                                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-gray-600 dark:text-gray-400 text-xs">
                                            {{ \Carbon\Carbon::parse($mov->date)->format('d/m/Y H:i') }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center">
                                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium {{ $typeColors[$mov->movement_type] ?? $typeColors['OTHER'] }}">
                                                {{ $typeLabels[$mov->movement_type] ?? $typeLabels['OTHER'] }}
                                            </span>
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 font-mono text-xs">
                                            {{ $mov->rack }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right {{ ($mov->qty_in ?? 0) > 0 ? 'text-green-600 dark:text-green-400 font-semibold' : 'text-gray-400' }}">
                                            {{ ($mov->qty_in ?? 0) > 0 ? '+' . number_format($mov->qty_in) : '-' }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right {{ ($mov->qty_out ?? 0) > 0 ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-gray-400' }}">
                                            {{ ($mov->qty_out ?? 0) > 0 ? '-' . number_format($mov->qty_out) : '-' }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-semibold text-gray-800 dark:text-gray-200">
                                            {{ number_format($mov->stock_after ?? 0) }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-xs text-gray-500 dark:text-gray-400">
                                            {{ $mov->exp_date_in ? \Carbon\Carbon::parse($mov->exp_date_in)->format('d/m/Y') : '-' }}
                                        </td>
                                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-xs text-gray-500 dark:text-gray-400 max-w-[200px] truncate" title="{{ $mov->ref_code }}">
                                            {{ $mov->ref_code }}
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @else
                    <div class="text-center py-8">
                        <div class="text-gray-400 dark:text-gray-500 text-4xl mb-3">📋</div>
                        <p class="text-gray-500 dark:text-gray-400">Tidak ada riwayat mutasi</p>
                    </div>
                @endif
            </div>
        </div>
    </div>
</x-filament-panels::page>
