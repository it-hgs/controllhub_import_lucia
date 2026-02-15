<x-filament-panels::page>
    <div class="space-y-6">
        {{-- Search Form --}}
        <x-filament::section>
            <x-slot name="heading">
                Cari Sales Order
            </x-slot>
            <x-slot name="description">
                Masukkan nomor SO untuk melihat tracking lengkap
            </x-slot>

            <form wire:submit="searchSO" class="space-y-4">
                <div class="flex gap-3">
                    <div class="flex-1">
                        <x-filament::input.wrapper>
                            <x-filament::input
                                type="text"
                                wire:model="soNumber"
                                placeholder="Contoh: SO20240101001"
                                required
                            />
                        </x-filament::input.wrapper>
                    </div>
                    <x-filament::button type="submit" icon="heroicon-o-magnifying-glass">
                        Track SO
                    </x-filament::button>
                </div>
            </form>
        </x-filament::section>

        {{-- Tracking Results --}}
        @if($trackingData)
            {{-- Header Info --}}
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center gap-2">
                        <x-heroicon-o-document-text class="w-6 h-6 text-primary-500"/>
                        <span>Informasi Sales Order</span>
                    </div>
                </x-slot>

                <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Nomor SO</p>
                        <p class="text-lg font-bold">{{ $trackingData['so_number'] }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Invoice Number</p>
                        <p class="text-lg font-semibold">{{ $trackingData['invoice']->invoice_number ?? '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Tanggal Invoice</p>
                        <p class="text-lg">{{ $trackingData['invoice']->invoice_date ? \Carbon\Carbon::parse($trackingData['invoice']->invoice_date)->format('d M Y') : '-' }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Customer</p>
                        <p class="font-semibold">{{ $trackingData['invoice']->retailer_name }}</p>
                        <p class="text-sm text-gray-500">{{ $trackingData['invoice']->retailer_code }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Area</p>
                        <p class="font-semibold">{{ $trackingData['invoice']->rec_areacode }}</p>
                    </div>
                    <div>
                        <p class="text-sm text-gray-500 dark:text-gray-400">Total Nilai</p>
                        <p class="text-lg font-bold text-success-600">Rp {{ number_format($trackingData['invoice']->net_value ?? 0, 0, ',', '.') }}</p>
                    </div>
                </div>
            </x-filament::section>

            {{-- Timeline Tracking --}}
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center gap-2">
                        <x-heroicon-o-map class="w-6 h-6 text-primary-500"/>
                        <span>Tracking History</span>
                    </div>
                </x-slot>

                <div class="relative">
                    {{-- Vertical Line --}}
                    <div class="absolute top-0 bottom-0 left-5 w-0.5 bg-gray-200 dark:bg-gray-700"></div>

                    @foreach($trackingData['timeline'] as $index => $track)
                        @php
                            $isWarning = $track['color'] === 'warning';
                            $bgColor = $isWarning ? 'bg-warning-100 dark:bg-warning-900/50' : 'bg-success-100 dark:bg-success-900/50';
                            $iconColor = $isWarning ? 'w-5 h-5 text-warning-600 dark:text-warning-400' : 'w-5 h-5 text-success-600 dark:text-success-400';
                            $textColor = $isWarning ? 'text-warning-600 dark:text-warning-400' : 'text-success-600 dark:text-success-400';
                        @endphp
                        <div class="relative flex items-start gap-4 pb-8 {{ $loop->last ? '' : '' }}">
                            {{-- Icon Circle --}}
                            <div class="relative z-10 flex-shrink-0 flex items-center justify-center w-10 h-10 rounded-full {{ $bgColor }} ring-4 ring-white dark:ring-gray-900">
                                <x-dynamic-component :component="$track['icon']" :class="$iconColor" />
                            </div>

                            {{-- Content --}}
                            <div class="flex-1 min-w-0 pt-0.5">
                                <div class="flex items-center justify-between gap-4">
                                    <h3 class="text-base font-semibold {{ $textColor }}">
                                        {{ $track['stage'] }}
                                    </h3>
                                    <span class="text-sm text-gray-500 dark:text-gray-400 whitespace-nowrap">
                                        {{ $track['timestamp'] ? \Carbon\Carbon::parse($track['timestamp'])->format('d M Y, H:i') : '-' }}
                                    </span>
                                </div>
                                <p class="mt-1 text-sm text-gray-600 dark:text-gray-300">
                                    {{ $track['description'] }}
                                </p>
                                @if($track['status'] === 'in_progress')
                                    <span class="inline-flex items-center gap-1 px-2 py-1 mt-2 text-xs font-medium rounded-full bg-warning-100 text-warning-700 dark:bg-warning-900 dark:text-warning-300">
                                        <x-heroicon-o-clock class="w-3 h-3"/>
                                        Dalam Proses
                                    </span>
                                @endif
                            </div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            {{-- Product Details --}}
            <x-filament::section>
                <x-slot name="heading">
                    <div class="flex items-center gap-2">
                        <x-heroicon-o-shopping-bag class="w-6 h-6 text-primary-500"/>
                        <span>Detail Produk ({{ count($trackingData['details']) }} Item)</span>
                    </div>
                </x-slot>

                <div class="overflow-x-auto">
                    <table class="w-full text-sm border-collapse">
                        <thead>
                            <tr class="bg-gray-100 dark:bg-gray-800">
                                <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300 w-12">No</th>
                                <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300 w-24">SKU</th>
                                <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Nama Produk</th>
                                <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300 w-20">Qty</th>
                                <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300 w-16">Unit</th>
                                <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-center font-semibold text-gray-700 dark:text-gray-300 w-32">Status</th>
                                <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300 w-32">Harga/Unit</th>
                                <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300 w-36">Total</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($trackingData['details'] as $detail)
                                @php
                                    // Check if this SKU has return
                                    $returnData = collect($trackingData['returns'] ?? [])->firstWhere('sku', $detail->sku);
                                    $qtyReturn = $returnData ? $returnData->qty_return_total : 0;
                                    $qtyNet = $detail->qty - $qtyReturn;
                                    
                                    // Determine status
                                    if ($qtyReturn == 0) {
                                        $status = 'Terkirim';
                                        $statusColor = 'success';
                                        $statusIcon = '✓';
                                    } elseif ($qtyNet == 0) {
                                        $status = 'Full Return';
                                        $statusColor = 'danger';
                                        $statusIcon = '✗';
                                    } else {
                                        $status = 'Sebagian Return';
                                        $statusColor = 'warning';
                                        $statusIcon = '⚠';
                                    }
                                @endphp
                                <tr class="hover:bg-gray-50 dark:hover:bg-gray-800/50">
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-center">{{ $loop->iteration }}</td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 font-mono text-xs">{{ $detail->sku }}</td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3">
                                        <span class="font-medium">{{ $detail->product_name ?? '-' }}</span>
                                        @if($qtyReturn > 0)
                                            <div class="text-xs text-{{ $statusColor }}-600 mt-1">
                                                Return: {{ number_format($qtyReturn, 0, ',', '.') }} pcs → Diterima: {{ number_format($qtyNet, 0, ',', '.') }} pcs
                                            </div>
                                        @endif
                                    </td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right font-semibold">{{ number_format($detail->qty, 0, ',', '.') }}</td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-center">{{ $detail->unit }}</td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-center">
                                        <span class="inline-flex items-center px-2.5 py-1 rounded-full text-xs font-semibold bg-{{ $statusColor }}-100 text-{{ $statusColor }}-700 dark:bg-{{ $statusColor }}-900/30 dark:text-{{ $statusColor }}-400">
                                            <span class="mr-1">{{ $statusIcon }}</span>
                                            {{ $status }}
                                        </span>
                                    </td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right">Rp {{ number_format($detail->unit_price ?? 0, 0, ',', '.') }}</td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right font-bold text-success-600 dark:text-success-400">Rp {{ number_format($detail->net_value ?? 0, 0, ',', '.') }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                        <tfoot class="bg-gray-50 dark:bg-gray-800 font-bold">
                            <tr>
                                <td colspan="7" class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right">Grand Total:</td>
                                <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right text-success-600 dark:text-success-400">
                                    Rp {{ number_format($trackingData['invoice']->net_value ?? 0, 0, ',', '.') }}
                                </td>
                            </tr>
                        </tfoot>
                    </table>
                </div>
            </x-filament::section>

            {{-- Return Details (jika ada) --}}
            @if(!empty($trackingData['returns']) && count($trackingData['returns']) > 0)
                <x-filament::section>
                    <x-slot name="heading">
                        <div class="flex items-center gap-2">
                            <x-heroicon-o-arrow-uturn-left class="w-6 h-6 text-warning-500"/>
                            <span>Barang Dikembalikan ({{ count($trackingData['returns']) }} Item)</span>
                        </div>
                    </x-slot>
                    <x-slot name="description">
                        @php
                            $totalSent = collect($trackingData['details'])->sum('qty');
                            $totalReturn = $trackingData['return_summary']['total_qty'] ?? 0;
                            $returnDate = $trackingData['return_summary']['date'] ?? null;
                            $returnDesc = $trackingData['return_summary']['description'] ?? null;
                        @endphp
                        <div>
                            <div>Total {{ $totalReturn }} pcs barang dikembalikan (Code: {{ $trackingData['return_summary']['code'] ?? '-' }})</div>
                            @if($returnDate)
                                <div class="text-sm text-gray-600 dark:text-gray-400 mt-1">
                                    📅 Tanggal Return: {{ date('d M Y H:i', strtotime($returnDate)) }}
                                    @if($returnDesc)
                                        <span class="ml-2">• {{ $returnDesc }}</span>
                                    @endif
                                </div>
                            @endif
                            @if($totalReturn > $totalSent)
                                <div class="mt-1 text-sm text-warning-600 dark:text-warning-400">
                                    ⚠️ <strong>Catatan:</strong> Return lebih banyak dari yang dikirim ({{ $totalSent }} pcs). 
                                    Kemungkinan ini adalah bundled shipment (beberapa SO dalam 1 pengiriman).
                                </div>
                            @endif
                        </div>
                    </x-slot>

                    <div class="overflow-x-auto">
                        <table class="w-full text-sm border-collapse">
                            <thead class="bg-warning-50 dark:bg-warning-900/20">
                                <tr>
                                    <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300 w-12">No</th>
                                    <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300 w-24">SKU</th>
                                    <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Nama Produk</th>
                                    <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right font-semibold text-gray-700 dark:text-gray-300 w-20">Qty Kirim</th>
                                    <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right font-semibold text-warning-700 dark:text-warning-300 w-20">Qty Return</th>
                                    <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right font-semibold text-success-700 dark:text-success-300 w-20">Net (Diterima)</th>
                                    <th class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-left font-semibold text-gray-700 dark:text-gray-300">Alasan</th>
                                </tr>
                            </thead>
                            <tbody>
                                @foreach($trackingData['returns'] as $return)
                                    @php
                                        $sentProduct = collect($trackingData['details'])->firstWhere('sku', $return->sku);
                                        $isFromThisSO = $sentProduct !== null;
                                        $qtySent = $isFromThisSO ? $sentProduct->qty : 0;
                                        $qtyReturn = $return->qty_return_total;
                                        $qtyNet = $qtySent - $qtyReturn;
                                    @endphp
                                    <tr class="hover:bg-warning-50/50 dark:hover:bg-warning-900/10 {{ !$isFromThisSO ? 'bg-gray-50/50 dark:bg-gray-800/30' : '' }}">
                                        <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-center">{{ $loop->iteration }}</td>
                                        <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 font-mono text-xs">
                                            {{ $return->sku }}
                                            @if(!$isFromThisSO)
                                                <span class="block text-xs text-gray-500 mt-1" title="SKU ini tidak ada di SO ini">(dari SO lain)</span>
                                            @endif
                                        </td>
                                        <td class="border border-gray-200 dark:border-gray-700 px-4 py-3">
                                            <span class="font-medium">{{ $return->product_name ?? '-' }}</span>
                                        </td>
                                        <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right">
                                            @if($isFromThisSO)
                                                <span class="font-semibold text-blue-600">{{ number_format($qtySent, 0, ',', '.') }}</span>
                                                <span class="text-xs text-gray-500 ml-1">{{ $sentProduct->unit }}</span>
                                            @else
                                                <span class="text-gray-400">-</span>
                                            @endif
                                        </td>
                                        <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right">
                                            <span class="font-semibold text-warning-600">{{ number_format($qtyReturn, 0, ',', '.') }}</span>
                                            @if($return->req_qty_retur_ctn > 0)
                                                <span class="text-xs text-gray-500 ml-1">({{ $return->req_qty_retur_ctn }} CTN)</span>
                                            @endif
                                        </td>
                                        <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right">
                                            @if($isFromThisSO)
                                                <span class="font-semibold {{ $qtyNet > 0 ? 'text-success-600' : 'text-gray-600' }}">
                                                    {{ number_format($qtyNet, 0, ',', '.') }}
                                                </span>
                                                @if($qtyNet == 0)
                                                    <span class="block text-xs text-warning-600 mt-1">Full Return</span>
                                                @endif
                                            @else
                                                <span class="text-gray-400">N/A</span>
                                            @endif
                                        </td>
                                        <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-sm text-gray-600 dark:text-gray-400">{{ $return->reason ?? '-' }}</td>
                                    </tr>
                                @endforeach
                            </tbody>
                            <tfoot class="bg-warning-50 dark:bg-warning-900/20 font-bold">
                                <tr>
                                    <td colspan="3" class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right">Total:</td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right text-blue-600">
                                        @php
                                            $totalQtySent = collect($trackingData['returns'])
                                                ->filter(function($ret) use ($trackingData) {
                                                    return collect($trackingData['details'])->firstWhere('sku', $ret->sku) !== null;
                                                })
                                                ->sum(function($ret) use ($trackingData) {
                                                    $sent = collect($trackingData['details'])->firstWhere('sku', $ret->sku);
                                                    return $sent ? $sent->qty : 0;
                                                });
                                        @endphp
                                        {{ number_format($totalQtySent, 0, ',', '.') }} pcs
                                    </td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right text-warning-600">
                                        {{ number_format($trackingData['return_summary']['total_qty'] ?? 0, 0, ',', '.') }} pcs
                                    </td>
                                    <td class="border border-gray-200 dark:border-gray-700 px-4 py-3 text-right text-success-600">
                                        {{ number_format($totalQtySent - ($trackingData['return_summary']['total_qty'] ?? 0), 0, ',', '.') }} pcs
                                    </td>
                                    <td class="border border-gray-200 dark:border-gray-700"></td>
                                </tr>
                            </tfoot>
                        </table>
                    </div>
                </x-filament::section>
            @endif

        @elseif($soNumber)
            {{-- No Results --}}
            <x-filament::section>
                <div class="text-center py-12">
                    <x-heroicon-o-magnifying-glass class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-600 mb-4"/>
                    <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Sales Order Tidak Ditemukan
                    </h3>
                    <p class="text-gray-500 dark:text-gray-400">
                        Nomor SO "{{ $soNumber }}" tidak ditemukan dalam sistem.
                    </p>
                </div>
            </x-filament::section>
        @else
            {{-- Initial State --}}
            <x-filament::section>
                <div class="text-center py-12">
                    <x-heroicon-o-map class="w-16 h-16 mx-auto text-gray-400 dark:text-gray-600 mb-4"/>
                    <h3 class="text-lg font-semibold text-gray-700 dark:text-gray-300 mb-2">
                        Tracking Sales Order
                    </h3>
                    <p class="text-gray-500 dark:text-gray-400 mb-4">
                        Masukkan nomor Sales Order untuk melihat status tracking pengiriman.
                    </p>
                    <p class="text-sm text-gray-400 dark:text-gray-500">
                        Anda dapat melihat timeline lengkap dari SO hingga pengiriman selesai.
                    </p>
                </div>
            </x-filament::section>
        @endif
    </div>
</x-filament-panels::page>
