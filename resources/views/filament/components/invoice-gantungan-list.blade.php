<div class="space-y-4" x-data="{ expandedInvoice: null }">
    {{-- Summary --}}
    <div class="grid grid-cols-2 gap-4 p-4 bg-danger-50 dark:bg-danger-950 rounded-lg border border-danger-200 dark:border-danger-800">
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Invoice</p>
            <p class="text-xl font-bold text-danger-600 dark:text-danger-400">{{ $jumlahInvoice }} Invoice</p>
        </div>
        <div>
            <p class="text-sm text-gray-500 dark:text-gray-400">Total Hutang</p>
            <p class="text-xl font-bold text-danger-600 dark:text-danger-400">Rp {{ number_format($totalHutang, 0, ',', '.') }}</p>
        </div>
    </div>

    <p class="text-xs text-gray-500 dark:text-gray-400 flex items-center gap-1">
        <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
            <path stroke-linecap="round" stroke-linejoin="round" d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z" />
        </svg>
        Klik pada baris invoice untuk melihat detail produk
    </p>

    {{-- Invoice List --}}
    <div class="space-y-3">
        @foreach($invoices as $index => $invoice)
            @php
                $sisa = $invoice->inv_value - ($invoice->inv_valuepay ?? 0);
            @endphp
            <div class="border border-gray-200 dark:border-gray-700 rounded-lg overflow-hidden">
                {{-- Invoice Header Row - Clickable --}}
                <div 
                    class="bg-white dark:bg-gray-900 hover:bg-gray-50 dark:hover:bg-gray-800 cursor-pointer transition-colors"
                    x-on:click="expandedInvoice = expandedInvoice === {{ $index }} ? null : {{ $index }}"
                >
                    <div class="p-4">
                        <div class="flex items-center justify-between">
                            <div class="flex items-center gap-3">
                                <div class="flex items-center justify-center w-8 h-8 rounded-full bg-danger-100 dark:bg-danger-900">
                                    <svg class="w-4 h-4 text-danger-600 dark:text-danger-400" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                        <path stroke-linecap="round" stroke-linejoin="round" d="M19.5 14.25v-2.625a3.375 3.375 0 0 0-3.375-3.375h-1.5A1.125 1.125 0 0 1 13.5 7.125v-1.5a3.375 3.375 0 0 0-3.375-3.375H8.25m0 12.75h7.5m-7.5 3H12M10.5 2.25H5.625c-.621 0-1.125.504-1.125 1.125v17.25c0 .621.504 1.125 1.125 1.125h12.75c.621 0 1.125-.504 1.125-1.125V11.25a9 9 0 0 0-9-9Z" />
                                    </svg>
                                </div>
                                <div>
                                    <p class="font-semibold text-gray-900 dark:text-white">{{ $invoice->inv_code }}</p>
                                    <p class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ \Carbon\Carbon::parse($invoice->inv_date)->format('d M Y') }}
                                        @if($invoice->inv_invoice_number)
                                            &bull; {{ $invoice->inv_invoice_number }}
                                        @endif
                                    </p>
                                </div>
                            </div>
                            <div class="flex items-center gap-6">
                                <div class="text-right hidden sm:block">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Nilai Invoice</p>
                                    <p class="font-medium text-gray-900 dark:text-white">Rp {{ number_format($invoice->inv_value, 0, ',', '.') }}</p>
                                </div>
                                <div class="text-right">
                                    <p class="text-xs text-gray-500 dark:text-gray-400">Sisa Hutang</p>
                                    <p class="font-bold text-danger-600 dark:text-danger-400">Rp {{ number_format($sisa, 0, ',', '.') }}</p>
                                </div>
                                <svg 
                                    class="w-5 h-5 text-gray-400 transition-transform"
                                    x-bind:class="{ 'rotate-180': expandedInvoice === {{ $index }} }"
                                    xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m19.5 8.25-7.5 7.5-7.5-7.5" />
                                </svg>
                            </div>
                        </div>
                    </div>
                </div>

                {{-- Product Details - Expandable --}}
                <div 
                    x-show="expandedInvoice === {{ $index }}"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 transform -translate-y-2"
                    x-transition:enter-end="opacity-100 transform translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 transform translate-y-0"
                    x-transition:leave-end="opacity-0 transform -translate-y-2"
                    class="border-t border-gray-200 dark:border-gray-700"
                    style="display: none;"
                >
                    <div class="p-4 bg-gray-50 dark:bg-gray-800/50">
                        {{-- Payment Info --}}
                        <div class="grid grid-cols-3 gap-4 mb-4 p-3 bg-white dark:bg-gray-900 rounded-lg">
                            <div>
                                <p class="text-xs text-gray-500">Sudah Dibayar</p>
                                <p class="font-medium text-success-600 dark:text-success-400">
                                    Rp {{ number_format($invoice->inv_valuepay ?? 0, 0, ',', '.') }}
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">Status Pembayaran</p>
                                <p class="font-medium">
                                    @if(($invoice->inv_valuepay ?? 0) == 0)
                                        <span class="px-2 py-1 text-xs rounded-full bg-danger-100 text-danger-700 dark:bg-danger-900 dark:text-danger-300">Belum Bayar</span>
                                    @elseif($sisa > 0)
                                        <span class="px-2 py-1 text-xs rounded-full bg-warning-100 text-warning-700 dark:bg-warning-900 dark:text-warning-300">Sebagian</span>
                                    @else
                                        <span class="px-2 py-1 text-xs rounded-full bg-success-100 text-success-700 dark:bg-success-900 dark:text-success-300">Lunas</span>
                                    @endif
                                </p>
                            </div>
                            <div>
                                <p class="text-xs text-gray-500">No. SO</p>
                                <p class="font-medium text-gray-700 dark:text-gray-300 text-xs truncate">
                                    {{ $invoice->inv_sales_order_number ?? '-' }}
                                </p>
                            </div>
                        </div>

                        {{-- Products Table --}}
                        @if(isset($invoice->products) && count($invoice->products) > 0)
                            <div class="overflow-x-auto rounded-lg border border-gray-200 dark:border-gray-700">
                                <table class="w-full text-sm">
                                    <thead>
                                        <tr class="text-xs text-gray-500 dark:text-gray-400 uppercase bg-gray-100 dark:bg-gray-800">
                                            <th class="px-3 py-2 text-left">SKU</th>
                                            <th class="px-3 py-2 text-left">Nama Produk</th>
                                            <th class="px-3 py-2 text-center">Qty</th>
                                            <th class="px-3 py-2 text-right">Harga</th>
                                            <th class="px-3 py-2 text-center">Disc</th>
                                            <th class="px-3 py-2 text-right">Total</th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-gray-100 dark:divide-gray-800">
                                        @foreach($invoice->products as $product)
                                            <tr class="bg-white dark:bg-gray-900 hover:bg-gray-50 dark:hover:bg-gray-800">
                                                <td class="px-3 py-2 font-mono text-xs text-gray-600 dark:text-gray-400">
                                                    {{ $product->sku ?: '-' }}
                                                </td>
                                                <td class="px-3 py-2 text-gray-900 dark:text-white text-xs">
                                                    {{ $product->product_name ?: '-' }}
                                                </td>
                                                <td class="px-3 py-2 text-center text-gray-600 dark:text-gray-400">
                                                    {{ number_format($product->qty, 0) }} {{ $product->unit }}
                                                </td>
                                                <td class="px-3 py-2 text-right text-gray-600 dark:text-gray-400">
                                                    Rp {{ number_format($product->price, 0, ',', '.') }}
                                                </td>
                                                <td class="px-3 py-2 text-center text-gray-500 dark:text-gray-500 text-xs">
                                                    {{ $product->discount ?: '-' }}
                                                </td>
                                                <td class="px-3 py-2 text-right font-medium text-gray-900 dark:text-white">
                                                    Rp {{ number_format($product->total, 0, ',', '.') }}
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                    <tfoot>
                                        <tr class="bg-gray-100 dark:bg-gray-800 font-semibold">
                                            <td colspan="5" class="px-3 py-2 text-right text-gray-900 dark:text-white">
                                                Total:
                                            </td>
                                            <td class="px-3 py-2 text-right text-gray-900 dark:text-white">
                                                Rp {{ number_format($invoice->inv_value, 0, ',', '.') }}
                                            </td>
                                        </tr>
                                    </tfoot>
                                </table>
                            </div>
                        @else
                            <div class="text-center py-6 text-gray-500 dark:text-gray-400 bg-white dark:bg-gray-900 rounded-lg">
                                <svg class="w-10 h-10 mx-auto mb-2 opacity-50" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5" stroke="currentColor">
                                    <path stroke-linecap="round" stroke-linejoin="round" d="m21 7.5-9-5.25L3 7.5m18 0-9 5.25m9-5.25v9l-9 5.25M3 7.5l9 5.25M3 7.5v9l9 5.25m0-9v9" />
                                </svg>
                                <p class="text-sm">Detail produk tidak tersedia</p>
                            </div>
                        @endif
                    </div>
                </div>
            </div>
        @endforeach
    </div>

    {{-- Footer --}}
    <div class="p-4 bg-danger-100 dark:bg-danger-900/50 rounded-lg">
        <div class="flex items-center justify-between">
            <span class="font-bold text-gray-900 dark:text-white">TOTAL SISA HUTANG</span>
            <span class="text-xl font-bold text-danger-600 dark:text-danger-400">
                Rp {{ number_format($totalHutang, 0, ',', '.') }}
            </span>
        </div>
    </div>

    @if(count($invoices) >= 10)
        <p class="text-sm text-gray-500 dark:text-gray-400 text-center">
            * Menampilkan 10 invoice terbaru. Mungkin ada invoice lain yang tidak ditampilkan.
        </p>
    @endif
</div>
