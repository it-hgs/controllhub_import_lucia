<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Invoice Outstanding
        </x-slot>

        @php
            $invoices = $this->outstandingInvoices;
            
            function formatIdrInvoice($value) {
                if (!$value || $value == 0) return 'Rp 0';
                $num = (float) $value;
                if ($num >= 1000000000) {
                    return 'Rp ' . number_format($num / 1000000000, 1, ',', '.') . ' M';
                } elseif ($num >= 1000000) {
                    return 'Rp ' . number_format($num / 1000000, 1, ',', '.') . ' Jt';
                } elseif ($num >= 1000) {
                    return 'Rp ' . number_format($num / 1000, 0, ',', '.') . ' Rb';
                }
                return 'Rp ' . number_format($num, 0, ',', '.');
            }
        @endphp

        @if($invoices->count() > 0)
            <div class="overflow-x-auto space-y-4">
                @php
                    $grandTotal = 0;
                @endphp
                @foreach($invoices as $invoice)
                    @php
                        $outstanding = $invoice->outstanding ?? 0;
                        $grandTotal += $outstanding;
                    @endphp
                    <div class="border border-gray-300 dark:border-gray-600 rounded-lg overflow-hidden">
                        {{-- Invoice Header --}}
                        <div class="bg-blue-50 dark:bg-blue-900/30 px-4 py-3 border-b border-gray-300 dark:border-gray-600">
                            <div class="flex justify-between items-center">
                                <div>
                                    <span class="font-semibold text-gray-700 dark:text-gray-300">Invoice:</span>
                                    <span class="font-mono font-bold text-blue-700 dark:text-blue-400 ml-2">{{ $invoice->inv_number ?? '-' }}</span>
                                    <span class="text-gray-500 dark:text-gray-400 ml-4">
                                        @if($invoice->inv_date)
                                            {{ \Carbon\Carbon::parse($invoice->inv_date)->format('d/m/Y') }}
                                        @endif
                                    </span>
                                </div>
                                <div class="text-right">
                                    <div class="text-xs text-gray-500 dark:text-gray-400">Total Outstanding</div>
                                    <div class="text-lg font-bold text-red-600 dark:text-red-400">{{ formatIdrInvoice($outstanding) }}</div>
                                </div>
                            </div>
                        </div>

                        {{-- Gantungan Items --}}
                        @if(isset($invoice->gantungan) && $invoice->gantungan->count() > 0)
                            <table class="w-full text-sm">
                                <thead>
                                    <tr class="bg-gray-100 dark:bg-gray-700">
                                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-300">Kode Produk</th>
                                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-300">Nama Produk</th>
                                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Nilai</th>
                                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Terbayar</th>
                                        <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Gantungan</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($invoice->gantungan as $item)
                                        <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-gray-800 dark:text-gray-200 font-mono text-xs">
                                                {{ $item->inv_product_code ?? '-' }}
                                            </td>
                                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-gray-800 dark:text-gray-200">
                                                {{ $item->inv_product_name ?? '-' }}
                                            </td>
                                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right text-gray-800 dark:text-gray-200">
                                                {{ formatIdrInvoice($item->inv_value ?? 0) }}
                                            </td>
                                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right text-green-600 dark:text-green-400">
                                                {{ formatIdrInvoice($item->inv_valuepay ?? 0) }}
                                            </td>
                                            <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-semibold text-red-600 dark:text-red-400">
                                                {{ formatIdrInvoice($item->item_outstanding ?? 0) }}
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <div class="px-4 py-3 text-sm text-gray-500 dark:text-gray-400">
                                Tidak ada detail gantungan
                            </div>
                        @endif
                    </div>
                @endforeach

                {{-- Grand Total --}}
                <div class="bg-red-50 dark:bg-red-900/30 border border-red-300 dark:border-red-600 rounded-lg px-4 py-3">
                    <div class="flex justify-between items-center">
                        <span class="font-bold text-gray-700 dark:text-gray-300 text-lg">Total Keseluruhan Outstanding:</span>
                        <span class="font-bold text-red-700 dark:text-red-400 text-xl">{{ formatIdrInvoice($grandTotal) }}</span>
                    </div>
                </div>
            </div>
            
            @if($invoices->count() >= 50)
                <div class="mt-3 text-xs text-gray-500 dark:text-gray-400 text-center">
                    Menampilkan 50 invoice terbaru yang belum lunas
                </div>
            @endif
        @else
            <div class="text-center py-8">
                <div class="text-gray-400 dark:text-gray-500 text-4xl mb-3">✅</div>
                <p class="text-gray-500 dark:text-gray-400 font-medium">Tidak ada invoice outstanding</p>
                <p class="text-gray-400 dark:text-gray-500 text-sm">Customer ini tidak memiliki invoice yang belum lunas</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
