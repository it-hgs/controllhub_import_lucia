@php
    use App\Services\DirectStockQueryService;
    
    $record = $getRecord();
    $service = new DirectStockQueryService();
    
    // Use area_code for filtering movements
    $areaCode = $record->area_code ?? null;
    
    try {
        $movements = $service->getRecentMovements(
            $record->product_code, 
            $areaCode,
            50
        );
    } catch (\Throwable $e) {
        $movements = collect([]);
        // Uncomment for debugging: dump($e->getMessage());
    }
    
    // Movement type badge colors
    $typeColors = [
        'STOCK_IN' => 'bg-green-100 text-green-700 dark:bg-green-900 dark:text-green-300',
        'STOCK_OUT' => 'bg-red-100 text-red-700 dark:bg-red-900 dark:text-red-300',
        'RETURN' => 'bg-blue-100 text-blue-700 dark:bg-blue-900 dark:text-blue-300',
        'ADJUSTMENT' => 'bg-yellow-100 text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300',
        'RACK_TRANSFER' => 'bg-purple-100 text-purple-700 dark:bg-purple-900 dark:text-purple-300',
        'OTHER' => 'bg-gray-100 text-gray-700 dark:bg-gray-700 dark:text-gray-300',
    ];
    
    $typeLabels = [
        'STOCK_IN' => '📥 Masuk',
        'STOCK_OUT' => '📤 Keluar',
        'RETURN' => '🔄 Retur',
        'ADJUSTMENT' => '⚖️ Adjustment',
        'RACK_TRANSFER' => '🔀 Pindah Rak',
        'OTHER' => '📋 Lainnya',
    ];
@endphp

<div class="w-full">
    @if($movements->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="bg-gray-100 dark:bg-gray-700">
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">Tanggal</th>
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">Tipe</th>
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-300">Rak</th>
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Qty In</th>
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Qty Out</th>
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Stock Akhir</th>
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-300">Referensi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($movements as $movement)
                        @php
                            $type = $movement->movement_type ?? 'OTHER';
                            $badgeColor = $typeColors[$type] ?? $typeColors['OTHER'];
                            $label = $typeLabels[$type] ?? $type;
                        @endphp
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center text-gray-600 dark:text-gray-400 text-xs whitespace-nowrap">
                                @if($movement->date)
                                    {{ \Carbon\Carbon::parse($movement->date)->format('d/m/Y') }}
                                    <br>
                                    <span class="text-gray-400">{{ \Carbon\Carbon::parse($movement->date)->format('H:i') }}</span>
                                @else
                                    -
                                @endif
                            </td>
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center">
                                <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium {{ $badgeColor }}">
                                    {{ $label }}
                                </span>
                            </td>
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-gray-800 dark:text-gray-200 font-mono text-xs">
                                {{ $movement->rack ?? '-' }}
                            </td>
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right {{ ($movement->qty_in ?? 0) > 0 ? 'text-green-600 dark:text-green-400 font-semibold' : 'text-gray-400' }}">
                                @if(($movement->qty_in ?? 0) > 0)
                                    +{{ number_format($movement->qty_in, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right {{ ($movement->qty_out ?? 0) > 0 ? 'text-red-600 dark:text-red-400 font-semibold' : 'text-gray-400' }}">
                                @if(($movement->qty_out ?? 0) > 0)
                                    -{{ number_format($movement->qty_out, 0, ',', '.') }}
                                @else
                                    -
                                @endif
                            </td>
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right text-gray-800 dark:text-gray-200 font-semibold">
                                {{ number_format($movement->stock_after ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-gray-600 dark:text-gray-400 text-xs">
                                <div class="truncate max-w-[150px]" title="{{ $movement->ref_code ?? '-' }}">
                                    {{ $movement->ref_code ?? '-' }}
                                </div>
                                @if($movement->trans_type)
                                    <div class="text-gray-400 text-xs truncate max-w-[150px]" title="{{ $movement->trans_type }}">
                                        {{ $movement->trans_type }}
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        
        <div class="mt-3 text-xs text-gray-500 dark:text-gray-400 text-center">
            Menampilkan {{ $movements->count() }} transaksi terakhir
        </div>
        
        {{-- Legend --}}
        <div class="mt-4 flex flex-wrap gap-2 justify-center">
            @foreach($typeLabels as $type => $label)
                <span class="inline-flex items-center rounded-full px-2 py-1 text-xs font-medium {{ $typeColors[$type] }}">
                    {{ $label }}
                </span>
            @endforeach
        </div>
    @else
        <div class="text-center py-8">
            <div class="text-gray-400 dark:text-gray-500 text-5xl mb-3">📊</div>
            <p class="text-gray-500 dark:text-gray-400 font-medium">Tidak ada riwayat mutasi</p>
            <p class="text-gray-400 dark:text-gray-500 text-sm mt-1">Belum ada transaksi keluar/masuk untuk SKU ini</p>
        </div>
    @endif
</div>
