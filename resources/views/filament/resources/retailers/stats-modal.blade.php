@php
    $total = $stats['total'] ?? 0;
    $withCoords = $stats['with_coordinates'] ?? 0;
    $withMobile = $stats['with_mobile'] ?? 0;
    $withTelephone = $stats['with_telephone'] ?? 0;
    $withEmail = $stats['with_email'] ?? 0;
    $withContact = $stats['with_contact'] ?? 0;
    $heinzTotal = $stats['heinz_total'] ?? 0;
    $heinzWithCoords = $stats['heinz_with_coordinates'] ?? 0;
    $heinzWithMobile = $stats['heinz_with_mobile'] ?? 0;
@endphp

<div class="space-y-6">
    {{-- All Retailers --}}
    <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Semua Customer</h3>
        <div class="grid grid-cols-2 md:grid-cols-3 gap-4">
            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold text-primary-600">{{ number_format($total) }}</div>
                    <div class="text-sm text-gray-500">Total Customer</div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold {{ $total > 0 && ($withCoords / $total * 100) >= 70 ? 'text-success-600' : 'text-warning-600' }}">
                        {{ number_format($withCoords) }}
                    </div>
                    <div class="text-sm text-gray-500">
                        Punya Koordinat ({{ $total > 0 ? number_format($withCoords / $total * 100, 1) : 0 }}%)
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold {{ $total > 0 && ($withMobile / $total * 100) >= 70 ? 'text-success-600' : 'text-warning-600' }}">
                        {{ number_format($withMobile) }}
                    </div>
                    <div class="text-sm text-gray-500">
                        Punya No HP ({{ $total > 0 ? number_format($withMobile / $total * 100, 1) : 0 }}%)
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold text-gray-600">{{ number_format($withTelephone) }}</div>
                    <div class="text-sm text-gray-500">Punya Telepon</div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold text-gray-600">{{ number_format($withEmail) }}</div>
                    <div class="text-sm text-gray-500">Punya Email</div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold text-gray-600">{{ number_format($withContact) }}</div>
                    <div class="text-sm text-gray-500">Punya PIC</div>
                </div>
            </x-filament::section>
        </div>
    </div>

    {{-- Heinz Customers --}}
    <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Customer Heinz</h3>
        <div class="grid grid-cols-3 gap-4">
            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold text-primary-600">{{ number_format($heinzTotal) }}</div>
                    <div class="text-sm text-gray-500">Total Heinz</div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold {{ $heinzTotal > 0 && ($heinzWithCoords / $heinzTotal * 100) >= 80 ? 'text-success-600' : 'text-warning-600' }}">
                        {{ number_format($heinzWithCoords) }}
                    </div>
                    <div class="text-sm text-gray-500">
                        Map Ready ({{ $heinzTotal > 0 ? number_format($heinzWithCoords / $heinzTotal * 100, 1) : 0 }}%)
                    </div>
                </div>
            </x-filament::section>

            <x-filament::section>
                <div class="text-center">
                    <div class="text-3xl font-bold {{ $heinzTotal > 0 && ($heinzWithMobile / $heinzTotal * 100) >= 70 ? 'text-success-600' : 'text-warning-600' }}">
                        {{ number_format($heinzWithMobile) }}
                    </div>
                    <div class="text-sm text-gray-500">
                        WA Ready ({{ $heinzTotal > 0 ? number_format($heinzWithMobile / $heinzTotal * 100, 1) : 0 }}%)
                    </div>
                </div>
            </x-filament::section>
        </div>
    </div>

    {{-- Readiness Summary --}}
    <div>
        <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">Readiness untuk Handheld App</h3>
        <div class="overflow-x-auto">
            <table class="w-full text-sm">
                <thead>
                    <tr class="border-b dark:border-gray-700">
                        <th class="text-left py-2 px-4">Feature</th>
                        <th class="text-center py-2 px-4">Semua</th>
                        <th class="text-center py-2 px-4">Heinz</th>
                        <th class="text-center py-2 px-4">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <tr class="border-b dark:border-gray-700">
                        <td class="py-2 px-4">📍 Lokasi Map</td>
                        <td class="text-center py-2 px-4">{{ number_format($withCoords / max($total, 1) * 100, 1) }}%</td>
                        <td class="text-center py-2 px-4">{{ number_format($heinzWithCoords / max($heinzTotal, 1) * 100, 1) }}%</td>
                        <td class="text-center py-2 px-4">
                            @if($heinzWithCoords / max($heinzTotal, 1) * 100 >= 85)
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-success-100 text-success-800 dark:bg-success-800 dark:text-success-100">✅ Ready</span>
                            @else
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-warning-100 text-warning-800 dark:bg-warning-800 dark:text-warning-100">⚠️ Perlu Import</span>
                            @endif
                        </td>
                    </tr>
                    <tr class="border-b dark:border-gray-700">
                        <td class="py-2 px-4">📱 WhatsApp</td>
                        <td class="text-center py-2 px-4">{{ number_format($withMobile / max($total, 1) * 100, 1) }}%</td>
                        <td class="text-center py-2 px-4">{{ number_format($heinzWithMobile / max($heinzTotal, 1) * 100, 1) }}%</td>
                        <td class="text-center py-2 px-4">
                            @if($heinzWithMobile / max($heinzTotal, 1) * 100 >= 70)
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-success-100 text-success-800 dark:bg-success-800 dark:text-success-100">✅ Ready</span>
                            @else
                                <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-warning-100 text-warning-800 dark:bg-warning-800 dark:text-warning-100">⚠️ Perlu Import</span>
                            @endif
                        </td>
                    </tr>
                    <tr>
                        <td class="py-2 px-4">📸 Foto Toko/PIC</td>
                        <td class="text-center py-2 px-4">0%</td>
                        <td class="text-center py-2 px-4">0%</td>
                        <td class="text-center py-2 px-4">
                            <span class="inline-flex items-center px-2 py-1 rounded-full text-xs font-medium bg-danger-100 text-danger-800 dark:bg-danger-800 dark:text-danger-100">❌ Belum Ada</span>
                        </td>
                    </tr>
                </tbody>
            </table>
        </div>
    </div>
</div>
