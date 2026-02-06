<?php

namespace App\Filament\Resources\SoHeads\Schemas;

use Filament\Actions\Action;
use Filament\Infolists\Components\Grid;
use Filament\Infolists\Components\Group;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Infolists\Components\ViewEntry;
use Filament\Support\Enums\FontWeight;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class SoHeadInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // =====================================================
                // SECTION: INFORMASI SO
                // =====================================================
                Section::make('📋 Informasi Sales Order')
                    ->description('Detail informasi SO dari import')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->columnSpanFull()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('so_number')
                            ->label('Nomor SO')
                            ->weight(FontWeight::Bold)
                            
                            ->copyable()
                            ->icon('heroicon-o-document-duplicate'),
                        
                        TextEntry::make('so_date')
                            ->label('Tanggal SO')
                            ->date('d/m/Y')
                            ->icon('heroicon-o-calendar'),
                        
                        TextEntry::make('so_status')
                            ->label('Status SO')
                            ->badge()
                            ->color(fn(string $state): string => match ($state) {
                                'Credit Checked' => 'success',
                                'Pending' => 'warning',
                                'Cancelled' => 'danger',
                                default => 'gray',
                            }),
                        
                        TextEntry::make('upload_status')
                            ->label('Status Upload')
                            ->badge()
                            ->color(fn(?string $state): string => match ($state) {
                                'pending' => 'warning',
                                'sent' => 'success',
                                'failed' => 'danger',
                                default => 'gray',
                            })
                            ->placeholder('Belum diproses'),
                        
                        TextEntry::make('rec_areacode')
                            ->label('Area')
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        
                        TextEntry::make('import_batch')
                            ->label('Batch Import')
                            ->placeholder('-'),
                    ]),

                // =====================================================
                // SECTION: DAFTAR SEMUA SKU DALAM SO
                // =====================================================
                // Section::make('📦 Daftar Item SO')
                //     ->description(fn($record) => 'Semua SKU dalam SO: ' . $record->so_number)
                //     ->icon('heroicon-o-shopping-cart')
                //     ->collapsible()
                //     ->collapsed(false)
                //     ->view([
                //         ViewEntry::make('filament.resources.so-heads.components.so-items-list')
                //             ->columnSpanFull(),
                //     ]),
                    ViewEntry::make('📦 Daftar Item SO')
                            ->label('')
                            ->view('filament.resources.so-heads.components.so-items-list')
                            ->columnSpanFull(),
                            // ->visible(fn ($record) => $record->hasCoordinates()),
                // =====================================================
                // SECTION: INFORMASI TOKO
                // =====================================================
                Section::make('🏪 Informasi Toko')
                    ->description('Data retailer/toko')
                    ->icon('heroicon-o-building-storefront')
                    ->collapsible()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('retailer_code')
                            ->label('Kode Retailer')
                            ->weight(FontWeight::Bold)
                            ->copyable()
                            ->icon('heroicon-o-identification'),
                        
                        TextEntry::make('business_name')
                            ->label('Nama Toko')
                            ->weight(FontWeight::SemiBold)
                            ->columnSpan(2),
                        
                        IconEntry::make('is_retailer_valid')
                            ->label('Retailer Valid')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-x-circle')
                            ->trueColor('success')
                            ->falseColor('danger'),
                        
                        IconEntry::make('is_business_name_valid')
                            ->label('Nama Valid')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-x-circle')
                            ->trueColor('success')
                            ->falseColor('warning'),
                        
                        IconEntry::make('is_special_retailer')
                            ->label('Retailer Spesial')
                            ->boolean()
                            ->trueIcon('heroicon-o-star')
                            ->falseIcon('heroicon-o-minus')
                            ->trueColor('warning')
                            ->falseColor('gray'),
                        
                        TextEntry::make('cat1')
                            ->label('Kategori 1')
                            ->badge()
                            ->color('primary'),
                        
                        TextEntry::make('cat2')
                            ->label('Kategori 2')
                            ->badge()
                            ->color('info'),
                        
                        TextEntry::make('cat3')
                            ->label('Kategori 3')
                            ->badge()
                            ->color('gray')
                            ->placeholder('-'),
                    ]),
                // =====================================================
                // SECTION: KETERSEDIAAN STOK
                // =====================================================
                Section::make('📊 Ketersediaan Stok')
                    ->description('Stok dari temp_stock_sku (RCM)')
                    ->icon('heroicon-o-chart-bar')
                    ->collapsible()
                    ->columns(3)
                    ->schema([
                        TextEntry::make('principal_stock_keeping_unit')
                            ->label('SKU')
                            ->weight(FontWeight::Bold)
                            ->copyable()
                            ->icon('heroicon-o-cube'),
                        
                        TextEntry::make('available_stock')
                            ->label('🎯 Stok Tersedia')
                            ->numeric()
                            ->weight(FontWeight::Bold)
                            ->badge()
                            ->color(function ($state, $record) {
                                if ($state === null) return 'gray';
                                if ($state <= 0) return 'danger';
                                if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                                return 'success';
                            })
                            ->suffix(function ($state, $record) {
                                if ($state === null) return ' (Belum divalidasi)';
                                if ($state <= 0) return ' (Habis)';
                                if ($record->order_quantity && $state < $record->order_quantity) {
                                    return ' (Kurang dari order)';
                                }
                                return ' (Mencukupi)';
                            }),
                        
                        TextEntry::make('order_quantity')
                            ->label('Qty Order')
                            ->numeric()
                            ->badge()
                            ->color('info'),
                        
                        TextEntry::make('preferred_unit_bisnis')
                            ->label('Unit Bisnis')
                            ->badge()
                            ->color(fn(?string $state): string => match ($state) {
                                'Heinz Project' => 'success',
                                'Heinz' => 'warning',
                                'Multi' => 'info',
                                'Trading' => 'gray',
                                'DAI' => 'primary',
                                'Japfa' => 'danger',
                                'Unilever' => 'success',
                                'Gain Yum' => 'warning',
                                'BukaMart' => 'info',
                                'Mitra Bukalapak' => 'primary',
                                default => 'danger',
                            })
                            ->placeholder('⚠️ BELUM DISET')
                            ->icon(fn(?string $state) => $state ? 'heroicon-o-building-office' : 'heroicon-o-exclamation-triangle'),
                        
                        TextEntry::make('payment_method')
                            ->label('Payment Method')
                            ->badge()
                            ->formatStateUsing(fn(?string $state): string => match ($state) {
                                '0' => 'Cash',
                                '1' => 'Credit',
                                default => '-',
                            })
                            ->color(fn(?string $state): string => match ($state) {
                                '0' => 'success',
                                '1' => 'warning',
                                default => 'gray',
                            })
                            ->placeholder('-')
                            ->icon('heroicon-o-banknotes'),
                        
                        TextEntry::make('stock_status')
                            ->label('Status Stok')
                            ->badge()
                            ->getStateUsing(function ($record) {
                                $stock = $record->available_stock;
                                $qty = $record->order_quantity ?? 0;
                                
                                if ($stock === null) return 'Belum Validasi';
                                if ($stock <= 0) return 'Tidak Tersedia';
                                if ($qty > 0 && $stock < $qty) return 'Stok Kurang';
                                return 'Stok Cukup';
                            })
                            ->color(function ($record) {
                                $stock = $record->available_stock;
                                $qty = $record->order_quantity ?? 0;
                                
                                if ($stock === null) return 'gray';
                                if ($stock <= 0) return 'danger';
                                if ($qty > 0 && $stock < $qty) return 'warning';
                                return 'success';
                            })
                            ->icon(function ($record) {
                                $stock = $record->available_stock;
                                $qty = $record->order_quantity ?? 0;
                                
                                if ($stock === null) return 'heroicon-o-question-mark-circle';
                                if ($stock <= 0) return 'heroicon-o-x-circle';
                                if ($qty > 0 && $stock < $qty) return 'heroicon-o-exclamation-triangle';
                                return 'heroicon-o-check-circle';
                            }),
                        
                        TextEntry::make('rec_areacode')
                            ->label('Area Stok')
                            ->badge()
                            ->color('info')
                            ->placeholder('-'),
                        
                        IconEntry::make('is_sku_valid')
                            ->label('SKU Valid')
                            ->boolean()
                            ->trueIcon('heroicon-o-check-circle')
                            ->falseIcon('heroicon-o-x-circle')
                            ->trueColor('success')
                            ->falseColor('danger'),
                    ]),

                // =====================================================
                // SECTION: INFORMASI SALESMAN
                // =====================================================
                Section::make('👤 Informasi Salesman')
                    ->description('Data salesperson yang menangani SO')
                    ->icon('heroicon-o-user-circle')
                    ->collapsible()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('sr_code')
                            ->label('Kode Sales')
                            ->weight(FontWeight::Bold)
                            ->copyable()
                            ->icon('heroicon-o-identification')
                            ->placeholder('-'),
                        
                        TextEntry::make('sr_name')
                            ->label('Nama Sales')
                            ->weight(FontWeight::SemiBold)
                            ->icon('heroicon-o-user')
                            ->placeholder('-'),
                    ]),

                // =====================================================
                // SECTION: HISTORY PEMBAYARAN LENGKAP (STANDALONE)
                // =====================================================
                Section::make('📜 History Pembayaran Lengkap')
                    ->description('Riwayat invoice toko dengan status pembayaran')
                    ->icon('heroicon-o-document-text')
                    ->collapsible()
                    ->collapsed(false)
                    ->columnSpanFull()
                    ->schema([
                        ViewEntry::make('history_pembayaran_lengkap')
                            ->view('filament.resources.so-heads.components.history-invoice-list')
                            ->columnSpanFull(),
                    ]),
                    
                // =====================================================
                // SECTION: GANTUNGAN TIDAK DI DRIVER (dari 2022+)
                // =====================================================
                Section::make('⚠️ Invoice Gantungan (Tidak di Driver)')
                    ->description('Invoice yang ada di Kasir tapi tidak ada di Driver')
                    ->icon('heroicon-o-exclamation-triangle')
                    ->collapsible()
                    ->collapsed(fn($record) => self::getGantunganTidakDiDriver($record->retailer_code)['jumlah'] === 0)
                    ->columnSpanFull()
                    ->headerActions([
                        Action::make('refresh_gantungan')
                            ->label('Refresh Data')
                            ->icon('heroicon-o-arrow-path')
                            ->color('info')
                            ->action(function ($record) {
                                // Clear cache
                                unset(self::$gantunganTidakDriverCache[$record->retailer_code]);
                            }),
                    ])
                    ->schema([
                        TextEntry::make('gantungan_tidak_driver_summary')
                            ->label('Ringkasan')
                            ->state(function ($record) {
                                $data = self::getGantunganTidakDiDriver($record->retailer_code);
                                $jumlah = $data['jumlah'];
                                $total = $data['total_amount'];
                                
                                if ($jumlah === 0) {
                                    return '✅ Tidak ada invoice gantungan (semua invoice sudah masuk ke driver table)';
                                }
                                
                                return "⚠️ Ditemukan {$jumlah} invoice gantungan dengan total nilai Rp " . number_format($total, 0, ',', '.');
                            })
                            ->badge()
                            ->color(function ($record) {
                                $data = self::getGantunganTidakDiDriver($record->retailer_code);
                                return $data['jumlah'] > 0 ? 'danger' : 'success';
                            })
                            ->columnSpanFull(),
                        
                        TextEntry::make('daftar_gantungan_tidak_driver')
                            ->label('Daftar Invoice Gantungan')
                            ->html()
                            ->state(function ($record) {
                                $data = self::getGantunganTidakDiDriver($record->retailer_code);
                                $invoices = $data['invoices'] ?? [];
                                
                                if (empty($invoices)) {
                                    return '<div class="text-green-600 dark:text-green-400 italic p-3 border border-green-300 dark:border-green-700 rounded bg-green-50 dark:bg-green-900/20 text-center">
                                        ✅ Tidak ada invoice gantungan untuk retailer ini.
                                    </div>';
                                }
                                
                                $lines = [];
                                $lines[] = "<div class='max-h-96 overflow-y-auto p-2.5 border border-red-300 dark:border-red-700 rounded-lg bg-red-50 dark:bg-red-900/20'>";
                                $lines[] = "<div class='mb-2.5 p-2 bg-red-100 dark:bg-red-900/40 rounded border-l-4 border-red-500 dark:border-red-400'>";
                                $lines[] = "<strong class='text-red-700 dark:text-red-400'>⚠️ PERHATIAN:</strong> <span class='text-gray-700 dark:text-gray-300'>Invoice di bawah ini ada di tabel <code class='px-1 py-0.5 bg-gray-200 dark:bg-gray-700 rounded text-xs'>Kasir</code> ";
                                $lines[] = "tapi <strong>TIDAK ADA</strong> di tabel <code class='px-1 py-0.5 bg-gray-200 dark:bg-gray-700 rounded text-xs'>Driver</code>. ";
                                $lines[] = "Ini mungkin menunjukkan masalah sinkronisasi data.</span>";
                                $lines[] = "</div>";
                                
                                foreach ($invoices as $inv) {
                                    $date = \Carbon\Carbon::parse($inv->invoice_date)->format('d/m/Y');
                                    $amount = number_format($inv->net_value, 0, ',', '.');
                                    
                                    // Check status dari driver table (jika ada)
                                    $driverInfo = $inv->driver_info ?? null;
                                    $statusBadge = '';
                                    $remarksBadge = '';
                                    
                                    if ($driverInfo) {
                                        // Status Pengiriman Badge
                                        if ($driverInfo->inv_status_pengiriman) {
                                            $statusColor = match($driverInfo->inv_status_pengiriman) {
                                                'Delivered' => 'bg-green-500 dark:bg-green-600',
                                                'Cancel' => 'bg-red-500 dark:bg-red-600',
                                                'Reschedule' => 'bg-orange-500 dark:bg-orange-600',
                                                'Selesai' => 'bg-emerald-600 dark:bg-emerald-700',
                                                default => 'bg-gray-500 dark:bg-gray-600'
                                            };
                                            $statusBadge = "<span class='{$statusColor} text-white px-2 py-0.5 rounded text-xs ml-1.5'>{$driverInfo->inv_status_pengiriman}</span>";
                                        }
                                        
                                        // Remarks Badge
                                        if ($driverInfo->inv_remarks) {
                                            $isLunas = (stripos($driverInfo->inv_remarks, 'lunas') !== false);
                                            $remarksColor = $isLunas ? 'bg-green-500 dark:bg-green-600' : 'bg-gray-500 dark:bg-gray-600';
                                            $remarksIcon = $isLunas ? '✅' : '💬';
                                            $remarksBadge = "<div class='mt-1'><span class='{$remarksColor} text-white px-2 py-0.5 rounded text-xs'>{$remarksIcon} {$driverInfo->inv_remarks}</span></div>";
                                        }
                                    }
                                    
                                    $lines[] = "<div class='mb-3 p-2.5 bg-white dark:bg-gray-800 border-l-4 border-red-500 dark:border-red-400 rounded shadow-sm'>";
                                    $lines[] = "<div class='flex justify-between items-start mb-1.5'>";
                                    $lines[] = "<div>";
                                    $lines[] = "<span class='font-bold text-red-600 dark:text-red-400 text-base'>{$inv->invoice_number}</span>";
                                    $lines[] = "<span class='text-gray-500 dark:text-gray-400 text-sm ml-2'>({$date})</span>";
                                    $lines[] = $statusBadge;
                                    $lines[] = "</div>";
                                    $lines[] = "<span class='font-semibold text-green-600 dark:text-green-400'>Rp {$amount}</span>";
                                    $lines[] = "</div>";
                                    
                                    $lines[] = "<div class='grid grid-cols-2 gap-2 text-sm text-gray-700 dark:text-gray-300'>";
                                    $lines[] = "<div><span class='text-gray-500 dark:text-gray-400'>SO:</span> <strong>{$inv->sales_order_number}</strong></div>";
                                    $lines[] = "<div><span class='text-gray-500 dark:text-gray-400'>Type:</span> {$inv->type}</div>";
                                    $lines[] = "<div><span class='text-gray-500 dark:text-gray-400'>Status:</span> <span class='bg-yellow-100 dark:bg-yellow-900/40 px-1.5 py-0.5 rounded text-yellow-800 dark:text-yellow-300'>{$inv->status}</span></div>";
                                    $lines[] = "<div><span class='text-gray-500 dark:text-gray-400'>Branch:</span> {$inv->branch_code}</div>";
                                    $lines[] = "</div>";
                                    
                                    // Tampilkan remarks jika ada
                                    if ($remarksBadge) {
                                        $lines[] = $remarksBadge;
                                    }
                                    
                                    $lines[] = "</div>";
                                }
                                
                                $lines[] = "</div>";
                                return implode("", $lines);
                            })
                            ->columnSpanFull()
                            ->visible(fn($record) => self::getGantunganTidakDiDriver($record->retailer_code)['jumlah'] > 0),
                    ]),
                    
                // =====================================================
                // SECTION: INFORMASI PRODUK
                // =====================================================
                // Section::make('📦 Informasi Produk')
                //     ->description('Detail SKU dan quantity')
                //     ->icon('heroicon-o-cube')
                //     ->collapsible()
                //     ->columns(3)
                //     ->schema([
                //         TextEntry::make('principal_stock_keeping_unit')
                //             ->label('SKU')
                //             ->weight(FontWeight::Bold)
                //             ->copyable()
                //             ->icon('heroicon-o-qr-code'),
                        
                //         TextEntry::make('product_description')
                //             ->label('Deskripsi Produk')
                //             ->columnSpan(2)
                //             ->placeholder('-'),
                        
                //         TextEntry::make('order_quantity')
                //             ->label('Qty Order')
                //             ->numeric()
                //             ->weight(FontWeight::Bold)
                //             ->icon('heroicon-o-shopping-cart'),
                        
                //         TextEntry::make('uom')
                //             ->label('Satuan')
                //             ->badge()
                //             ->color('gray'),
                        
                //         IconEntry::make('is_sku_valid')
                //             ->label('SKU Valid')
                //             ->boolean()
                //             ->trueIcon('heroicon-o-check-circle')
                //             ->falseIcon('heroicon-o-x-circle')
                //             ->trueColor('success')
                //             ->falseColor('danger'),
                //     ]),

                
                // =====================================================
                // SECTION: INFORMASI TAMBAHAN
                // =====================================================
                Section::make('📝 Informasi Tambahan')
                    ->description('Pesan upload dan timestamp')
                    ->icon('heroicon-o-information-circle')
                    ->collapsible()
                    ->collapsed()
                    ->columns(2)
                    ->schema([
                        TextEntry::make('upload_message')
                            ->label('Pesan Upload')
                            ->columnSpanFull()
                            ->placeholder('Tidak ada pesan')
                            ->markdown(),
                        
                        TextEntry::make('created_at')
                            ->label('Dibuat')
                            ->dateTime('d/m/Y H:i:s')
                            ->icon('heroicon-o-clock'),
                        
                        TextEntry::make('updated_at')
                            ->label('Terakhir Update')
                            ->dateTime('d/m/Y H:i:s')
                            ->icon('heroicon-o-arrow-path'),
                    ]),
            ]);
    }

    /**
     * Get gantungan tidak di driver (invoice di h_import tapi tidak di driver)
     * Hanya mengambil invoice dari tahun 2022 ke atas
     * 
     * @param string $retailerCode
     * @param string|null $branchCode Optional branch code to filter by
     * @return array
     */
    protected static array $gantunganTidakDriverCache = [];
    
    protected static function getGantunganTidakDiDriver(string $retailerCode, ?string $branchCode = null): array
    {
        // Cache key berbeda untuk setiap branch
        $cacheKey = $retailerCode . ($branchCode ? "_{$branchCode}" : '');
        
        if (isset(self::$gantunganTidakDriverCache[$cacheKey])) {
            return self::$gantunganTidakDriverCache[$cacheKey];
        }
        
        try {
            // Query untuk mencari invoice yang ada di h_import tapi tidak di driver
            // Hanya ambil dari tahun 2022 ke atas
            // Sekarang dengan LEFT JOIN ke driver untuk ambil remarks dan status pengiriman (jika ada)
            $query = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import as h')
                ->leftJoin('TGU_tr_invoice_d_driver as d', 'd.inv_invoice_number', '=', 'h.invoice_number')
                ->where('h.retailer_code', $retailerCode)
                ->where('h.invoice_date', '>=', '2022-01-01')
                ->whereNull('d.inv_invoice_number'); // Pastikan tidak ada di driver (NULL = tidak ada)
            
            // Filter berdasarkan branch jika parameter ada
            if ($branchCode) {
                $query->where('h.branch_code', $branchCode);
            }
            
            $invoices = $query->select([
                    'h.invoice_number',
                    'h.invoice_date',
                    'h.sales_order_number',
                    'h.type',
                    'h.net_value',
                    'h.status',
                    'h.branch_code',
                    'h.retailer_code',
                    'h.retailer_name',
                ])
                ->orderBy('h.invoice_date', 'desc')
                ->limit(100)
                ->get();
            
            // Untuk setiap invoice, cek apakah ada info di driver table dengan invoice_number yang sama
            // (meskipun join di atas NULL, ada kemungkinan ada duplicate dengan invoice_number berbeda)
            foreach ($invoices as $invoice) {
                $driverData = DB::connection('sqlsrv_tgu')
                    ->table('TGU_tr_invoice_d_driver')
                    ->where('inv_invoice_number', $invoice->invoice_number)
                    ->select([
                        'inv_remarks',
                        'inv_status_pengiriman',
                        'inv_statuspay',
                        'inv_code',
                    ])
                    ->first();
                
                $invoice->driver_info = $driverData;
            }
            
            $totalAmount = $invoices->sum('net_value');
            $jumlah = $invoices->count();
            
            self::$gantunganTidakDriverCache[$cacheKey] = [
                'invoices' => $invoices,
                'jumlah' => $jumlah,
                'total_amount' => $totalAmount,
            ];
        } catch (\Throwable $e) {
            Log::error('Error getting gantungan tidak di driver: ' . $e->getMessage());
            self::$gantunganTidakDriverCache[$cacheKey] = [
                'invoices' => collect(),
                'jumlah' => 0,
                'total_amount' => 0,
            ];
        }
        
        return self::$gantunganTidakDriverCache[$cacheKey];
    }

    /**
     * Get list of outstanding invoices for retailer
     */
    protected static array $invoiceListCache = [];
    
    protected static function getInvoiceList(string $retailerCode): array
    {
        if (isset(self::$invoiceListCache[$retailerCode])) {
            return self::$invoiceListCache[$retailerCode];
        }
        try {
            $invoices = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d')
                ->where('inv_retailer_code', $retailerCode)
                ->whereRaw('(inv_value - ISNULL(inv_valuepay, 0)) > 0')
                ->select([
                    'inv_code',
                    'inv_invoice_date as inv_date',
                    'inv_value',
                    'inv_valuepay',
                    'inv_statuspay',
                ])
                ->orderBy('inv_invoice_date', 'desc')
                ->limit(100)
                ->get()
                ->toArray();

            // Exclude invoice yang sudah lunas di driver
            $filtered = [];
            foreach ($invoices as $inv) {
                $driver = DB::connection('sqlsrv_tgu')
                    ->table('Driver')
                    ->where('inv_code', $inv->inv_code)
                    ->select('inv_remarks')
                    ->first();
                if ($driver && $driver->inv_remarks && stripos($driver->inv_remarks, 'lunas') !== false) {
                    continue;
                }
                $filtered[] = $inv;
            }
            self::$invoiceListCache[$retailerCode] = $filtered;
        } catch (\Throwable $e) {
            self::$invoiceListCache[$retailerCode] = [];
        }
        return self::$invoiceListCache[$retailerCode];
    }
}
