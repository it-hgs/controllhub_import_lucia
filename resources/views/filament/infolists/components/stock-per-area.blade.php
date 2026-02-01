@php
    use App\Services\DirectStockQueryService;
    
    $record = $getRecord();
    $service = new DirectStockQueryService();
    
    // Get the correct rec_comcode from warehouse relation
    $rcmCode = null;
    if ($record->warehouse && !empty($record->warehouse->rcm_codes)) {
        $rcmCode = $record->warehouse->rcm_codes[0] ?? null;
    }
    
    try {
        $stockPerArea = $service->getStockAllAreas($record->product_code, $rcmCode);
    } catch (\Throwable $e) {
        $stockPerArea = collect([]);
    }
    
    $totalStock = $stockPerArea->sum('stock');
@endphp

<div class="w-full">
    @if($stockPerArea->count() > 0)
        <div class="overflow-x-auto">
            <table class="w-full text-sm border-collapse">
                <thead>
                    <tr class="bg-gray-100 dark:bg-gray-700">
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-300">Area</th>
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Stock</th>
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">Jumlah Rak</th>
                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">Last Update</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach($stockPerArea as $area)
                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-gray-800 dark:text-gray-200 font-medium">
                                {{ $area->area_name ?? $area->area_code ?? '-' }}
                                @if($area->area_name && $area->area_name !== $area->area_code)
                                    <span class="text-xs text-gray-400 ml-1">({{ $area->area_code }})</span>
                                @endif
                            </td>
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right text-gray-800 dark:text-gray-200 font-semibold">
                                {{ number_format($area->stock ?? 0, 0, ',', '.') }}
                            </td>
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center text-gray-600 dark:text-gray-400">
                                {{ $area->rack_count ?? 0 }} rak
                            </td>
                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center text-gray-500 dark:text-gray-400 text-xs">
                                @if($area->last_updated)
                                    {{ \Carbon\Carbon::parse($area->last_updated)->format('d/m/Y H:i') }}
                                @else
                                    -
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
                <tfoot>
                    <tr class="bg-primary-50 dark:bg-primary-900/30">
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 font-bold text-gray-700 dark:text-gray-300">
                            Total
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-bold text-primary-700 dark:text-primary-400">
                            {{ number_format($totalStock, 0, ',', '.') }}
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center text-gray-600 dark:text-gray-400">
                            {{ $stockPerArea->sum('rack_count') }} rak
                        </td>
                        <td class="border border-gray-300 dark:border-gray-600 px-3 py-2"></td>
                    </tr>
                </tfoot>
            </table>
        </div>
    @else
        <div class="text-center py-6">
            <div class="text-gray-400 dark:text-gray-500 text-4xl mb-3">📦</div>
            <p class="text-gray-500 dark:text-gray-400 font-medium">Tidak ada data stock per area</p>
        </div>
    @endif
</div>
