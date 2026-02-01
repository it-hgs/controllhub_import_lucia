<x-filament-widgets::widget>
    <x-filament::section>
        <x-slot name="heading">
            Riwayat Pembayaran
        </x-slot>

        @php
            $payments = $this->paymentHistory;
            
            function formatIdrPayment($value) {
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

        @if($payments->count() > 0)
            <div class="overflow-x-auto">
                <table class="w-full text-sm border-collapse">
                    <thead>
                        <tr class="bg-gray-100 dark:bg-gray-700">
                            <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-left font-medium text-gray-700 dark:text-gray-300">No. Invoice</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">Tgl Invoice</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Nilai</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Dibayar</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-medium text-gray-700 dark:text-gray-300">Sisa</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">Status</th>
                            <th class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center font-medium text-gray-700 dark:text-gray-300">Tgl Bayar</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($payments as $payment)
                            @php
                                $nilai = $payment->inv_value ?? 0;
                                $dibayar = $payment->inv_valuepay ?? 0;
                                $sisa = $nilai - $dibayar;
                                $isLunas = $payment->inv_statuspay == '02';
                                $isPartial = $dibayar > 0 && !$isLunas;
                            @endphp
                            <tr class="hover:bg-gray-50 dark:hover:bg-gray-800">
                                <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-gray-800 dark:text-gray-200 font-mono text-xs">
                                    {{ $payment->inv_number ?? '-' }}
                                </td>
                                <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center text-gray-600 dark:text-gray-400">
                                    @if($payment->inv_date)
                                        {{ \Carbon\Carbon::parse($payment->inv_date)->format('d/m/Y') }}
                                    @else
                                        -
                                    @endif
                                </td>
                                <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right text-gray-800 dark:text-gray-200">
                                    {{ formatIdrPayment($nilai) }}
                                </td>
                                <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right text-green-600 dark:text-green-400">
                                    {{ formatIdrPayment($dibayar) }}
                                </td>
                                <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-right font-semibold {{ $sisa > 0 ? 'text-red-600 dark:text-red-400' : 'text-gray-600 dark:text-gray-400' }}">
                                    {{ formatIdrPayment($sisa) }}
                                </td>
                                <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center">
                                    @if($isLunas)
                                        <span class="inline-flex items-center rounded-full bg-green-100 px-2 py-1 text-xs font-medium text-green-700 dark:bg-green-900 dark:text-green-300">
                                            Lunas
                                        </span>
                                    @elseif($isPartial)
                                        <span class="inline-flex items-center rounded-full bg-yellow-100 px-2 py-1 text-xs font-medium text-yellow-700 dark:bg-yellow-900 dark:text-yellow-300">
                                            Partial
                                        </span>
                                    @else
                                        <span class="inline-flex items-center rounded-full bg-red-100 px-2 py-1 text-xs font-medium text-red-700 dark:bg-red-900 dark:text-red-300">
                                            Belum Bayar
                                        </span>
                                    @endif
                                </td>
                                <td class="border border-gray-300 dark:border-gray-600 px-3 py-2 text-center text-gray-600 dark:text-gray-400">
                                    @if($payment->inv_datepay)
                                        {{ \Carbon\Carbon::parse($payment->inv_datepay)->format('d/m/Y') }}
                                    @else
                                        -
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            
            @if($payments->count() >= 50)
                <div class="mt-3 text-xs text-gray-500 dark:text-gray-400 text-center">
                    Menampilkan 50 data terbaru
                </div>
            @endif
        @else
            <div class="text-center py-8">
                <div class="text-gray-400 dark:text-gray-500 text-4xl mb-3">💳</div>
                <p class="text-gray-500 dark:text-gray-400 font-medium">Tidak ada riwayat pembayaran</p>
                <p class="text-gray-400 dark:text-gray-500 text-sm">Customer ini belum memiliki data invoice</p>
            </div>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
