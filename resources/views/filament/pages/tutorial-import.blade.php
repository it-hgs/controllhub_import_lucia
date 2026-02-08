<x-filament-panels::page>
    <div class="space-y-8">
        {{-- Hero Section --}}
        <x-filament::section>
            <div class="text-center py-6">
                <div class="inline-flex items-center justify-center w-16 h-16 rounded-full bg-primary-100 dark:bg-primary-900 mb-4">
                    <x-heroicon-o-academic-cap class="w-8 h-8 text-primary-600 dark:text-primary-400" />
                </div>
                <h1 class="text-2xl font-bold text-gray-900 dark:text-white mb-2">
                    Panduan Penggunaan Sistem Import
                </h1>
                <p class="text-gray-600 dark:text-gray-400 max-w-2xl mx-auto">
                    Ikuti langkah-langkah berikut untuk memproses data dari Vendor sampai terkirim ke SQL Server RCM.
                </p>
            </div>
        </x-filament::section>

        {{-- Quick Navigation --}}
        <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
            <a href="#steps" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition border border-gray-200 dark:border-gray-700">
                <x-heroicon-o-list-bullet class="w-6 h-6 text-primary-600 mb-2" />
                <div class="font-medium">Langkah-langkah</div>
                <div class="text-sm text-gray-500">6 tahap proses</div>
            </a>
            <a href="#faq" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition border border-gray-200 dark:border-gray-700">
                <x-heroicon-o-question-mark-circle class="w-6 h-6 text-warning-600 mb-2" />
                <div class="font-medium">FAQ</div>
                <div class="text-sm text-gray-500">Pertanyaan umum</div>
            </a>
            <a href="{{ route('filament.admin.resources.sales-order-h-s.index') }}" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition border border-gray-200 dark:border-gray-700">
                <x-heroicon-o-arrow-right-circle class="w-6 h-6 text-success-600 mb-2" />
                <div class="font-medium">Mulai Import</div>
                <div class="text-sm text-gray-500">Vendor SO</div>
            </a>
            <a href="{{ route('filament.admin.pages.export-gantungan') }}" class="block p-4 bg-white dark:bg-gray-800 rounded-lg shadow hover:shadow-md transition border border-gray-200 dark:border-gray-700">
                <x-heroicon-o-arrow-down-tray class="w-6 h-6 text-info-600 mb-2" />
                <div class="font-medium">Export CSV</div>
                <div class="text-sm text-gray-500">Download data</div>
            </a>
        </div>

        {{-- Steps Section --}}
        <div id="steps">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6 flex items-center gap-2">
                <x-heroicon-o-list-bullet class="w-6 h-6" />
                Langkah-langkah Import
            </h2>

            <div class="space-y-4">
                @foreach($this->getSteps() as $step)
                <x-filament::section 
                    :collapsed="$step['number'] > 3"
                    collapsible
                >
                    <x-slot name="heading">
                        <div class="flex items-center gap-3">
                            <div class="flex-shrink-0 w-10 h-10 rounded-full bg-{{ $step['color'] }}-100 dark:bg-{{ $step['color'] }}-900 flex items-center justify-center">
                                <span class="text-{{ $step['color'] }}-600 dark:text-{{ $step['color'] }}-400 font-bold">{{ $step['number'] }}</span>
                            </div>
                            <div>
                                <div class="font-semibold text-gray-900 dark:text-white">{{ $step['title'] }}</div>
                                <div class="text-sm text-gray-500">{{ $step['description'] }}</div>
                            </div>
                        </div>
                    </x-slot>

                    <div class="pl-13 space-y-4">
                        {{-- Detail Steps --}}
                        <div class="space-y-2">
                            <h4 class="font-medium text-gray-700 dark:text-gray-300">Cara:</h4>
                            <ol class="list-decimal list-inside space-y-1 text-gray-600 dark:text-gray-400">
                                @foreach($step['details'] as $detail)
                                <li>{!! $detail !!}</li>
                                @endforeach
                            </ol>
                        </div>

                        {{-- Tips --}}
                        @if(!empty($step['tips']))
                        <div class="bg-blue-50 dark:bg-blue-900/20 rounded-lg p-4">
                            <h4 class="font-medium text-blue-800 dark:text-blue-300 flex items-center gap-2 mb-2">
                                <x-heroicon-o-light-bulb class="w-5 h-5" />
                                Tips
                            </h4>
                            <ul class="list-disc list-inside space-y-1 text-blue-700 dark:text-blue-400 text-sm">
                                @foreach($step['tips'] as $tip)
                                <li>{{ $tip }}</li>
                                @endforeach
                            </ul>
                        </div>
                        @endif
                    </div>
                </x-filament::section>
                @endforeach
            </div>
        </div>

        {{-- Flow Diagram --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-arrow-path class="w-5 h-5" />
                    Diagram Alur Proses
                </div>
            </x-slot>

            <div class="overflow-x-auto">
                <div class="flex items-center justify-center gap-2 min-w-max py-4">
                    {{-- Step 1: Import --}}
                    <div class="flex flex-col items-center">
                        <div class="w-20 h-20 rounded-lg bg-primary-100 dark:bg-primary-900 flex items-center justify-center">
                            <x-heroicon-o-arrow-up-tray class="w-8 h-8 text-primary-600" />
                        </div>
                        <div class="text-xs mt-2 text-center font-medium">Import CSV</div>
                        <div class="text-xs text-gray-500">H + D</div>
                    </div>
                    
                    <x-heroicon-o-arrow-right class="w-6 h-6 text-gray-400 flex-shrink-0" />
                    
                    {{-- Step 2: Validate --}}
                    <div class="flex flex-col items-center">
                        <div class="w-20 h-20 rounded-lg bg-info-100 dark:bg-info-900 flex items-center justify-center">
                            <x-heroicon-o-shield-check class="w-8 h-8 text-info-600" />
                        </div>
                        <div class="text-xs mt-2 text-center font-medium">Validasi</div>
                        <div class="text-xs text-gray-500">Otomatis</div>
                    </div>
                    
                    <x-heroicon-o-arrow-right class="w-6 h-6 text-gray-400 flex-shrink-0" />
                    
                    {{-- Step 3: Review --}}
                    <div class="flex flex-col items-center">
                        <div class="w-20 h-20 rounded-lg bg-warning-100 dark:bg-warning-900 flex items-center justify-center">
                            <x-heroicon-o-exclamation-triangle class="w-8 h-8 text-warning-600" />
                        </div>
                        <div class="text-xs mt-2 text-center font-medium">Review</div>
                        <div class="text-xs text-gray-500">Perbaiki</div>
                    </div>
                    
                    <x-heroicon-o-arrow-right class="w-6 h-6 text-gray-400 flex-shrink-0" />
                    
                    {{-- Step 4: Draft --}}
                    <div class="flex flex-col items-center">
                        <div class="w-20 h-20 rounded-lg bg-success-100 dark:bg-success-900 flex items-center justify-center">
                            <x-heroicon-o-clipboard-document-check class="w-8 h-8 text-success-600" />
                        </div>
                        <div class="text-xs mt-2 text-center font-medium">Pilih SO</div>
                        <div class="text-xs text-gray-500">Draft</div>
                    </div>
                    
                    <x-heroicon-o-arrow-right class="w-6 h-6 text-gray-400 flex-shrink-0" />
                    
                    {{-- Step 5: Lock --}}
                    <div class="flex flex-col items-center">
                        <div class="w-20 h-20 rounded-lg bg-orange-100 dark:bg-orange-900 flex items-center justify-center">
                            <x-heroicon-o-lock-closed class="w-8 h-8 text-orange-600" />
                        </div>
                        <div class="text-xs mt-2 text-center font-medium">Verifikasi</div>
                        <div class="text-xs text-gray-500">& Lock</div>
                    </div>
                    
                    <x-heroicon-o-arrow-right class="w-6 h-6 text-gray-400 flex-shrink-0" />
                    
                    {{-- Step 6: Send --}}
                    <div class="flex flex-col items-center">
                        <div class="w-20 h-20 rounded-lg bg-success-100 dark:bg-success-900 flex items-center justify-center">
                            <x-heroicon-o-paper-airplane class="w-8 h-8 text-success-600" />
                        </div>
                        <div class="text-xs mt-2 text-center font-medium">Kirim</div>
                        <div class="text-xs text-gray-500">RCM</div>
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- Status Legend --}}
        <x-filament::section>
            <x-slot name="heading">
                <div class="flex items-center gap-2">
                    <x-heroicon-o-tag class="w-5 h-5" />
                    Keterangan Status
                </div>
            </x-slot>

            <div class="grid grid-cols-2 md:grid-cols-4 gap-4">
                <div class="flex items-center gap-2">
                    <x-filament::badge color="gray">pending</x-filament::badge>
                    <span class="text-sm text-gray-600 dark:text-gray-400">Belum diproses</span>
                </div>
                <div class="flex items-center gap-2">
                    <x-filament::badge color="info">draft ready</x-filament::badge>
                    <span class="text-sm text-gray-600 dark:text-gray-400">Di Invoice Ready</span>
                </div>
                <div class="flex items-center gap-2">
                    <x-filament::badge color="warning">locked</x-filament::badge>
                    <span class="text-sm text-gray-600 dark:text-gray-400">Sudah di-lock</span>
                </div>
                <div class="flex items-center gap-2">
                    <x-filament::badge color="success">sent</x-filament::badge>
                    <span class="text-sm text-gray-600 dark:text-gray-400">Terkirim RCM</span>
                </div>
            </div>

            <div class="mt-4 pt-4 border-t dark:border-gray-700">
                <h4 class="font-medium mb-3">Tab Filter Validasi:</h4>
                <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-3">
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-green-600">✅</span>
                        <strong>Aman Dikirim</strong> - Data valid, siap proses
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-red-600">❌</span>
                        <strong>Kode SKU Salah</strong> - SKU tidak ada di master
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-yellow-600">📦</span>
                        <strong>Stock Kurang</strong> - Stok tidak cukup
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-red-600">❌</span>
                        <strong>Toko Tidak Ada</strong> - Kode toko tidak valid
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-red-600">⚠️</span>
                        <strong>SO Double</strong> - SO sudah pernah diimport
                    </div>
                    <div class="flex items-center gap-2 text-sm">
                        <span class="text-orange-600">💰</span>
                        <strong>Ada Gantungan</strong> - Toko punya hutang
                    </div>
                </div>
            </div>
        </x-filament::section>

        {{-- FAQ Section --}}
        <div id="faq">
            <h2 class="text-xl font-bold text-gray-900 dark:text-white mb-6 flex items-center gap-2">
                <x-heroicon-o-question-mark-circle class="w-6 h-6" />
                Pertanyaan Umum (FAQ)
            </h2>

            <div class="space-y-3">
                @foreach($this->getFaqs() as $index => $faq)
                <x-filament::section 
                    :collapsed="true"
                    collapsible
                >
                    <x-slot name="heading">
                        <div class="flex items-center gap-2">
                            <span class="text-primary-600 font-bold">Q{{ $index + 1 }}.</span>
                            {{ $faq['question'] }}
                        </div>
                    </x-slot>

                    <div class="text-gray-600 dark:text-gray-400">
                        {{ $faq['answer'] }}
                    </div>
                </x-filament::section>
                @endforeach
            </div>
        </div>

        {{-- Help Contact --}}
        <x-filament::section>
            <div class="text-center py-4">
                <x-heroicon-o-chat-bubble-left-right class="w-12 h-12 text-gray-400 mx-auto mb-3" />
                <h3 class="text-lg font-medium text-gray-900 dark:text-white mb-2">Butuh Bantuan?</h3>
                <p class="text-gray-600 dark:text-gray-400 mb-4">
                    Jika ada pertanyaan atau kendala, silakan hubungi tim IT.
                </p>
                <div class="flex justify-center gap-4">
                    <a href="{{ route('filament.admin.pages.chat') }}" class="inline-flex items-center gap-2 text-primary-600 hover:text-primary-500">
                        <x-heroicon-o-chat-bubble-left-ellipsis class="w-5 h-5" />
                        Chat Room
                    </a>
                </div>
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
