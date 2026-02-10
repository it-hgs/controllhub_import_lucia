@php
    use Illuminate\Support\Facades\DB;
    
    $dispatchCode = $getState();
    
    // Get payment data from kasir tables for this dispatch
    // Link: inv_Dpcthcodeh -> kasir via inv_code
    
    // First get the invoice codes from driver handover
    $invoiceCodes = DB::connection('sqlsrv_tgu')
        ->table('TGU_tr_invoice_d_driver')
        ->where('inv_Dpcthcodeh', $dispatchCode)
        ->whereNotNull('inv_invoice_number')
        ->pluck('inv_invoice_number')
        ->toArray();
    
    if (empty($invoiceCodes)) {
        $kasirPayments = collect();
        $paymentSummary = [
            'cash' => 0,
            'giro' => 0,
            'transfer' => 0,
            'credit' => 0,
            'dompet' => 0,
            'total' => 0,
        ];
    } else {
        // Get payment details from kasir_invoice_in_driver tables
        $cashPayments = DB::connection('sqlsrv_tgu')
            ->table('tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_cash')
            ->whereIn('kasirbranchclosing_invinvoicenumber', $invoiceCodes)
            ->select([
                'kasirbranchclosing_invinvoicenumber as invoice_number',
                'kasirbranchclosing_value as value',
                'kasirbranchclosing_code as closing_code',
                DB::raw("'Cash' as payment_method"),
            ])
            ->get();
        
        $giroPayments = DB::connection('sqlsrv_tgu')
            ->table('tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_giro')
            ->whereIn('kasirbranchclosing_invinvoicenumber', $invoiceCodes)
            ->select([
                'kasirbranchclosing_invinvoicenumber as invoice_number',
                'kasirbranchclosing_value as value',
                'kasirbranchclosing_code as closing_code',
                DB::raw("'Giro' as payment_method"),
            ])
            ->get();
        
        $tfPayments = DB::connection('sqlsrv_tgu')
            ->table('tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_TF')
            ->whereIn('kasirbranchclosing_invinvoicenumber', $invoiceCodes)
            ->select([
                'kasirbranchclosing_invinvoicenumber as invoice_number',
                'kasirbranchclosing_value as value',
                'kasirbranchclosing_code as closing_code',
                DB::raw("'Transfer' as payment_method"),
            ])
            ->get();
        
        $creditPayments = DB::connection('sqlsrv_tgu')
            ->table('tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_credit')
            ->whereIn('kasirbranchclosing_invinvoicenumber', $invoiceCodes)
            ->select([
                'kasirbranchclosing_invinvoicenumber as invoice_number',
                'kasirbranchclosing_value as value',
                'kasirbranchclosing_code as closing_code',
                DB::raw("'Credit' as payment_method"),
            ])
            ->get();
        
        $dompetPayments = DB::connection('sqlsrv_tgu')
            ->table('tr_acc_transaksi_kasir_branch_closing_d_invoice_in_driver_dompet')
            ->whereIn('kasirbranchclosing_invinvoicenumber', $invoiceCodes)
            ->select([
                'kasirbranchclosing_invinvoicenumber as invoice_number',
                'kasirbranchclosing_value as value',
                'kasirbranchclosing_code as closing_code',
                DB::raw("'E-Wallet' as payment_method"),
            ])
            ->get();
        
        // Merge all payments
        $kasirPayments = $cashPayments
            ->concat($giroPayments)
            ->concat($tfPayments)
            ->concat($creditPayments)
            ->concat($dompetPayments)
            ->sortBy('invoice_number');
        
        $paymentSummary = [
            'cash' => $cashPayments->sum('value'),
            'giro' => $giroPayments->sum('value'),
            'transfer' => $tfPayments->sum('value'),
            'credit' => $creditPayments->sum('value'),
            'dompet' => $dompetPayments->sum('value'),
            'total' => $kasirPayments->sum('value'),
        ];
    }
    
    // Group by payment method for summary
    $methodSummary = $kasirPayments->groupBy('payment_method')
        ->map(fn($items) => [
            'count' => $items->count(),
            'total' => $items->sum('value'),
        ]);
@endphp

<div class="space-y-4">
    {{-- Summary Cards --}}
    <div class="grid grid-cols-6 gap-3 mb-4">
        <div class="bg-green-50 dark:bg-green-900/30 rounded-lg p-3 text-center">
            <div class="text-xl font-bold text-green-600 dark:text-green-400">
                💵 Rp {{ number_format($paymentSummary['cash'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-green-500 dark:text-green-300">Cash</div>
        </div>
        <div class="bg-blue-50 dark:bg-blue-900/30 rounded-lg p-3 text-center">
            <div class="text-xl font-bold text-blue-600 dark:text-blue-400">
                🏦 Rp {{ number_format($paymentSummary['giro'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-blue-500 dark:text-blue-300">Giro</div>
        </div>
        <div class="bg-purple-50 dark:bg-purple-900/30 rounded-lg p-3 text-center">
            <div class="text-xl font-bold text-purple-600 dark:text-purple-400">
                📲 Rp {{ number_format($paymentSummary['transfer'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-purple-500 dark:text-purple-300">Transfer</div>
        </div>
        <div class="bg-orange-50 dark:bg-orange-900/30 rounded-lg p-3 text-center">
            <div class="text-xl font-bold text-orange-600 dark:text-orange-400">
                💳 Rp {{ number_format($paymentSummary['credit'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-orange-500 dark:text-orange-300">Credit</div>
        </div>
        <div class="bg-pink-50 dark:bg-pink-900/30 rounded-lg p-3 text-center">
            <div class="text-xl font-bold text-pink-600 dark:text-pink-400">
                📱 Rp {{ number_format($paymentSummary['dompet'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-pink-500 dark:text-pink-300">E-Wallet</div>
        </div>
        <div class="bg-gray-100 dark:bg-gray-700 rounded-lg p-3 text-center">
            <div class="text-xl font-bold text-gray-800 dark:text-gray-100">
                💰 Rp {{ number_format($paymentSummary['total'], 0, ',', '.') }}
            </div>
            <div class="text-xs text-gray-600 dark:text-gray-300">TOTAL</div>
        </div>
    </div>

    {{-- Payment Method Summary --}}
    @if($methodSummary->count() > 0)
    <div class="flex gap-2 flex-wrap mb-4">
        @foreach($methodSummary as $method => $data)
            @php
                $badgeColor = match($method) {
                    'Cash' => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                    'Giro' => 'bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100',
                    'Transfer' => 'bg-purple-100 text-purple-800 dark:bg-purple-800 dark:text-purple-100',
                    'Credit' => 'bg-orange-100 text-orange-800 dark:bg-orange-800 dark:text-orange-100',
                    'E-Wallet' => 'bg-pink-100 text-pink-800 dark:bg-pink-800 dark:text-pink-100',
                    default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-100',
                };
                $icon = match($method) {
                    'Cash' => '💵',
                    'Giro' => '🏦',
                    'Transfer' => '📲',
                    'Credit' => '💳',
                    'E-Wallet' => '📱',
                    default => '💰',
                };
            @endphp
            <span class="inline-flex items-center px-3 py-1 rounded-full text-sm font-medium {{ $badgeColor }}">
                {{ $icon }} {{ $method }}: {{ $data['count'] }} transaksi
            </span>
        @endforeach
    </div>
    @endif

    {{-- Detail Table --}}
    <div class="overflow-x-auto border border-gray-200 dark:border-gray-700 rounded-lg">
        <table class="w-full text-sm divide-y divide-gray-200 dark:divide-gray-700">
            <thead class="bg-gray-50 dark:bg-gray-800">
                <tr>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">#</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Invoice No</th>
                    <th class="px-4 py-3 text-center font-medium text-gray-500 dark:text-gray-400">Metode Bayar</th>
                    <th class="px-4 py-3 text-right font-medium text-gray-500 dark:text-gray-400">Nilai</th>
                    <th class="px-4 py-3 text-left font-medium text-gray-500 dark:text-gray-400">Kode Closing</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-200 dark:divide-gray-700">
                @forelse($kasirPayments as $index => $payment)
                    @php
                        $methodColor = match($payment->payment_method) {
                            'Cash' => 'bg-green-100 text-green-800 dark:bg-green-800 dark:text-green-100',
                            'Giro' => 'bg-blue-100 text-blue-800 dark:bg-blue-800 dark:text-blue-100',
                            'Transfer' => 'bg-purple-100 text-purple-800 dark:bg-purple-800 dark:text-purple-100',
                            'Credit' => 'bg-orange-100 text-orange-800 dark:bg-orange-800 dark:text-orange-100',
                            'E-Wallet' => 'bg-pink-100 text-pink-800 dark:bg-pink-800 dark:text-pink-100',
                            default => 'bg-gray-100 text-gray-800 dark:bg-gray-700 dark:text-gray-100',
                        };
                        $methodIcon = match($payment->payment_method) {
                            'Cash' => '💵',
                            'Giro' => '🏦',
                            'Transfer' => '📲',
                            'Credit' => '💳',
                            'E-Wallet' => '📱',
                            default => '💰',
                        };
                    @endphp
                    <tr class="hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-4 py-3 text-gray-500">{{ $index + 1 }}</td>
                        <td class="px-4 py-3 font-medium text-gray-900 dark:text-gray-100">
                            {{ $payment->invoice_number ?: '-' }}
                        </td>
                        <td class="px-4 py-3 text-center">
                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium {{ $methodColor }}">
                                {{ $methodIcon }} {{ $payment->payment_method }}
                            </span>
                        </td>
                        <td class="px-4 py-3 text-right text-gray-900 dark:text-gray-100 font-medium">
                            Rp {{ number_format($payment->value ?? 0, 0, ',', '.') }}
                        </td>
                        <td class="px-4 py-3 text-gray-500 dark:text-gray-400">
                            {{ $payment->closing_code ?? '-' }}
                        </td>
                    </tr>
                @empty
                    <tr>
                        <td colspan="5" class="px-4 py-8 text-center text-gray-500">
                            <div class="flex flex-col items-center">
                                <svg class="w-12 h-12 text-gray-400 mb-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8c-1.657 0-3 .895-3 2s1.343 2 3 2 3 .895 3 2-1.343 2-3 2m0-8c1.11 0 2.08.402 2.599 1M12 8V7m0 1v8m0 0v1m0-1c-1.11 0-2.08-.402-2.599-1M21 12a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                                </svg>
                                <span>Belum ada data pembayaran kasir untuk dispatch ini.</span>
                                <span class="text-xs text-gray-400 mt-1">Data akan muncul setelah driver menyerahkan uang ke kasir.</span>
                            </div>
                        </td>
                    </tr>
                @endforelse
            </tbody>
        </table>

        @if($kasirPayments->count() > 0)
            <div class="px-4 py-3 bg-gray-50 dark:bg-gray-800 border-t border-gray-200 dark:border-gray-700">
                <div class="flex justify-between items-center text-sm">
                    <span class="text-gray-500">
                        Total: <strong>{{ $kasirPayments->count() }}</strong> transaksi pembayaran
                    </span>
                    <span class="text-green-600 dark:text-green-400 font-medium">
                        Total Diserahkan ke Kasir: <strong>Rp {{ number_format($paymentSummary['total'], 0, ',', '.') }}</strong>
                    </span>
                </div>
            </div>
        @endif
    </div>
</div>
