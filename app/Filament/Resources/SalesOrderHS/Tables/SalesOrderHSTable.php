<?php

namespace App\Filament\Resources\SalesOrderHS\Tables;

use App\Filament\Imports\VendorSalesOrderHImporter;
use App\Filament\Resources\SalesOrderHS\SalesOrderHResource;
use App\Models\VendorSalesOrderD;
use App\Models\VendorSalesOrderH;
use App\Services\InvoiceGeneratorService;
use App\Services\InvoiceReadyGeneratorService;
use App\Services\VendorSalesOrderImporterService;
use App\Services\VendorSoValidationService;
use Filament\Actions\Action;
use Filament\Actions\BulkAction;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Placeholder;
use Filament\Notifications\Notification;
use Filament\Actions\Action as TableAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\Summarizers\Count;
use Filament\Tables\Columns\Summarizers\Sum;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Filament\Schemas\Components\Section;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\HtmlString;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportFileUploads\TemporaryUploadedFile;

class SalesOrderHSTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->query(fn () => VendorSalesOrderD::query()
                ->whereHas('header', fn ($q) => $q->where('user_id', Auth::id()))
                ->with('header')
                ->orderBy('vendor_sales_order_h_id', 'desc')
                ->orderBy('line_number', 'asc')
            )
            ->poll(null) // Nonaktifkan auto-refresh untuk performa
            ->defaultPaginationPageOption(25)
            ->paginated([10, 25, 50, 100])
            ->groups([
                Group::make('sales_order_number')
                    ->label('SO Number')
                    ->collapsible()
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(function ($record) {
                        $header = $record->header;
                        if (!$header) {
                            return $record->sales_order_number;
                        }
                        
                        // Get retailer name from RCM - dengan cache
                        $cacheKey = 'retailer_name_' . md5(trim($header->retailer_code));
                        $retailerName = Cache::remember($cacheKey, 300, function () use ($header) {
                            try {
                                $retailer = \App\Models\SqlServer\Retailer::where('code', trim($header->retailer_code))->first();
                                return $retailer?->business_name ?? $header->retailer_code;
                            } catch (\Throwable $e) {
                                return $header->retailer_code;
                            }
                        });
                        
                        // Get all details for this SO to calculate totals
                        $details = VendorSalesOrderD::where('sales_order_number', $record->sales_order_number)->get();
                        $totalSku = $details->count();
                        $totalAmount = $details->sum('line_net_value');
                        
                        $totalAmountFormatted = number_format($totalAmount, 0, ',', '.');
                        
                        // Return plain text - no HTML to avoid escaping issues
                        return "{$record->sales_order_number} | {$retailerName} | {$totalSku} SKU • Rp {$totalAmountFormatted}";
                    })
                    ->getDescriptionFromRecordUsing(function ($record) {
                        $header = $record->header;
                        if (!$header) return null;
                        
                        $issues = [];
                        
                        // Check retailer validation
                        if ($header->is_retailer_valid === false) {
                            $issues[] = '❌ Toko tidak valid';
                        }
                        
                        // Check SKU validation
                        if ($header->is_sku_valid === false) {
                            $invalidCount = $header->invalid_sku_count ?? 0;
                            $issues[] = '❌ ' . ($invalidCount > 0 ? "{$invalidCount} SKU tidak valid" : 'SKU tidak valid');
                        }
                        
                        // Check stock validation
                        if ($header->is_stock_sufficient === false) {
                            $issues[] = '⚠️ Stock tidak cukup';
                        }
                        
                        // Check duplicate SKU by product name
                        if ($header->has_duplicate_sku_by_name) {
                            $dupCount = $header->duplicate_sku_count ?? 0;
                            $issues[] = '🔶 ' . $dupCount . ' SKU duplicate (nama produk sama)';
                        }
                        
                        // Check duplicate
                        if ($header->is_duplicate) {
                            $issues[] = '⚠️ SO duplikat';
                        }
                        
                        // Check AR/Gantungan - dengan cache
                        $retailerCode = $header->retailer_code;
                        $gantunganAmount = 0;
                        if (!empty($retailerCode)) {
                            $cacheKey = 'gantungan_amount_' . md5($retailerCode);
                            $gantunganAmount = Cache::remember($cacheKey, 300, function () use ($retailerCode) {
                                try {
                                    return DB::connection('sqlsrv_tgu')
                                        ->table('tgu_tr_invoice_h_import as h')
                                        ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                                        ->where('h.retailer_code', $retailerCode)
                                        ->where('h.invoice_date', '>=', '2022-01-01')
                                        ->whereNull('d.inv_invoice_number')
                                        ->sum('h.net_value');
                                } catch (\Throwable $e) {
                                    return 0;
                                }
                            });
                        }
                        
                        if ($gantunganAmount > 0) {
                            $gantunganFormatted = number_format($gantunganAmount, 0, ',', '.');
                            $issues[] = '🔴 Gantungan Rp ' . $gantunganFormatted;
                        }
                        
                        // If no issues, show success
                        if (empty($issues)) {
                            // Check semua kriteria "Aman Dikirim" (kecuali qty 0)
                            if ($header->is_retailer_valid === true 
                                && $header->is_sku_valid === true 
                                && $header->is_stock_sufficient === true
                                && $header->is_business_name_valid === true
                                && $header->rec_areacode !== null
                                && $header->vendor_status === 'Closed'
                            ) {
                                return '✅ Semua validasi OK';
                            }
                            // Belum divalidasi
                            return '⚪ Belum divalidasi';
                        }
                        
                        return implode(' • ', $issues);
                    }),
            ])
            ->defaultGroup('sales_order_number')
            ->collapsedGroupsByDefault()
            ->groupingSettingsInDropdownOnDesktop()
            ->columns([
                TextColumn::make('stock_keeping_unit')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->color(function ($record) {
                        if ($record->is_sku_valid === false) return 'danger';
                        if ($record->is_duplicate_sku_by_name) return 'warning';
                        return null;
                    })
                    ->tooltip(function ($record) {
                        if ($record->is_sku_valid === false) {
                            return 'SKU tidak ditemukan di master produk (ProductBusiness)';
                        }
                        if ($record->is_duplicate_sku_by_name) {
                            $correctSku = $record->suggested_correct_sku;
                            $productName = $record->product_name_from_master;
                            return "⚠️ SKU Duplicate!\nProduk: {$productName}\nSKU yang disarankan: {$correctSku}\n\n👉 Klik SKU untuk perbaiki";
                        }
                        return null;
                    })
                    ->badge(fn ($record) => $record->is_duplicate_sku_by_name)
                    ->action(
                        TableAction::make('editSku')
                            ->icon('heroicon-o-pencil-square')
                            ->color('warning')
                            ->form(function ($record) {
                                return [
                                    Section::make()
                                        ->schema([
                                            Placeholder::make('current_info')
                                                ->label('Info Duplikasi')
                                                ->content(fn () => "⚠️ Produk: **{$record->product_name_from_master}**\n\nDitemukan multiple SKU untuk produk yang sama dalam SO ini."),
                                            
                                            TextInput::make('current_sku')
                                                ->label('SKU Sekarang')
                                                ->default($record->stock_keeping_unit)
                                                ->disabled()
                                                ->dehydrated(false),
                                            
                                            Select::make('new_sku')
                                                ->label('Ubah ke SKU')
                                                ->options(function () use ($record) {
                                                    $options = [];
                                                    
                                                    // Suggest correct SKU
                                                    if ($record->suggested_correct_sku) {
                                                        $options[$record->suggested_correct_sku] = $record->suggested_correct_sku . ' (Disarankan)';
                                                    }
                                                    
                                                    // Add current SKU as option
                                                    $options[$record->stock_keeping_unit] = $record->stock_keeping_unit . ' (Saat ini)';
                                                    
                                                    // Find other SKUs with same product name in this SO
                                                    $otherSkus = VendorSalesOrderD::where('vendor_sales_order_h_id', $record->vendor_sales_order_h_id)
                                                        ->where('product_name_from_master', $record->product_name_from_master)
                                                        ->where('id', '!=', $record->id)
                                                        ->pluck('stock_keeping_unit', 'stock_keeping_unit')
                                                        ->toArray();
                                                    
                                                    $options = array_merge($options, $otherSkus);
                                                    
                                                    return $options;
                                                })
                                                ->searchable()
                                                ->required()
                                                ->default($record->suggested_correct_sku ?? $record->stock_keeping_unit)
                                                ->helperText('Pilih SKU yang benar atau ketik manual SKU baru'),
                                            
                                            Placeholder::make('note')
                                                ->label('Catatan')
                                                ->content('Setelah SKU diubah, sistem akan re-validasi stock untuk SKU yang baru.'),
                                        ]),
                                ];
                            })
                            ->action(function ($data, $record) {
                                $oldSku = $record->stock_keeping_unit;
                                $newSku = $data['new_sku'];
                                
                                if ($oldSku === $newSku) {
                                    Notification::make()
                                        ->title('Tidak ada perubahan')
                                        ->body('SKU baru sama dengan SKU sebelumnya')
                                        ->warning()
                                        ->send();
                                    return;
                                }
                                
                                // Update SKU
                                $record->update([
                                    'stock_keeping_unit' => $newSku,
                                ]);
                                
                                // Re-validate untuk check stock dengan SKU baru
                                $header = $record->header;
                                if ($header) {
                                    $service = new VendorSoValidationService();
                                    $service->validateDuplicateSku($header);
                                    
                                    // Revalidate stock if area is set
                                    if ($header->rec_areacode) {
                                        $service->validateSingle($header);
                                    }
                                }
                                
                                Notification::make()
                                    ->title('SKU Berhasil Diubah')
                                    ->body("SKU diubah dari {$oldSku} → {$newSku}")
                                    ->success()
                                    ->duration(5000)
                                    ->send();
                                
                                Log::info("Manual SKU correction", [
                                    'detail_id' => $record->id,
                                    'old_sku' => $oldSku,
                                    'new_sku' => $newSku,
                                    'product' => $record->product_name_from_master,
                                    'user_id' => Auth::id(),
                                ]);
                            })
                            ->modalHeading('Edit SKU Duplicate')
                            ->modalWidth('lg')
                            ->hidden(fn ($record) => ! $record->is_duplicate_sku_by_name)
                    ),

                TextColumn::make('description')
                    ->label('Nama Produk')
                    ->state(function ($record) {
                        // Cache product name lookup - 5 menit
                        $cacheKey = 'product_name_' . md5($record->stock_keeping_unit);
                        return Cache::remember($cacheKey, 300, function () use ($record) {
                            try {
                                $product = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $record->stock_keeping_unit)
                                    ->first();
                                return $product?->SKU_description ?? '-';
                            } catch (\Throwable $e) {
                                return '-';
                            }
                        });
                    })
                    ->limit(35)
                    ->tooltip(fn ($state) => $state),

                TextColumn::make('unit_quantity')
                    ->label('Qty')
                    ->numeric(0)
                    ->sortable()
                    ->summarize(Sum::make()->numeric(0)),

                TextColumn::make('discount_percentage')
                    ->label('Diskon')
                    ->badge()
                    ->state(function ($record) {
                        $breakdown = $record->calculateDiscountBreakdown();
                        return $breakdown['discount_percentage'] ?? 0;
                    })
                    ->formatStateUsing(fn ($state) => number_format($state, 2) . '%')
                    ->color(function ($state) {
                        if ($state <= 0) return 'gray';
                        if ($state >= 20) return 'success';
                        if ($state >= 10) return 'info';
                        return 'warning';
                    })
                    ->tooltip(function ($record) {
                        $breakdown = $record->calculateDiscountBreakdown();
                        $discountValue = $breakdown['discount_value'] ?? 0;
                        if ($discountValue > 0) {
                            return 'Diskon: Rp ' . number_format($discountValue, 0, ',', '.');
                        }
                        return 'Tidak ada diskon';
                    }),

                TextColumn::make('unit')
                    ->label('Unit')
                    ->badge()
                    ->color('gray'),

                TextColumn::make('available_stock')
                    ->label('Stock')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->placeholder('-')
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->unit_quantity && $state < $record->unit_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(function ($state, $record) {
                        if ($state === null)
                            return 'Belum divalidasi';
                        if ($state <= 0)
                            return 'Stok tidak tersedia';
                        if ($record->unit_quantity && $state < $record->unit_quantity) {
                            return "Stok kurang: Order {$record->unit_quantity}, Tersedia {$state}";
                        }
                        return "Stok mencukupi: {$state}";
                    }),

                TextColumn::make('line_net_value')
                    ->label('Net Value')
                    ->money('IDR')
                    ->sortable()
                    ->summarize(Sum::make()->money('IDR')),

                TextColumn::make('vendor_status')
                    ->label('Status Vendor')
                    ->sortable()
                    ->toggleable()
                    ->badge()
                    ->state(fn ($record) => $record->header?->vendor_status ?? '-')
                    ->color(function ($state) {
                        return match(strtoupper($state)) {
                            'APPROVED' => 'success',
                            'PENDING' => 'warning',
                            'REJECTED' => 'danger',
                            'DRAFT' => 'gray',
                            default => 'info',
                        };
                    }),

                TextColumn::make('area_code')
                    ->label('Area')
                    ->sortable()
                    ->toggleable()
                    ->badge()
                    ->state(fn ($record) => $record->header?->rec_areacode ?? '-')
                    ->color(fn ($state) => $state && $state !== '-' ? 'info' : 'gray'),

                TextColumn::make('gantungan')
                    ->label('Gantungan')
                    ->toggleable(isToggledHiddenByDefault: true) // Hidden by default untuk performa
                    ->badge()
                    ->getStateUsing(function ($record) {
                        $header = $record->header;
                        $retailerCode = $header?->retailer_code;
                        
                        if (empty($retailerCode)) return 0;

                        // Cache gantungan per retailer - 5 menit
                        $cacheKey = 'gantungan_' . md5($retailerCode);
                        return Cache::remember($cacheKey, 300, function () use ($retailerCode, $record) {
                            try {
                                // Query invoice dari h_import yang tidak ada di driver (gantungan)
                                $gantunganInvoices = DB::connection('sqlsrv_tgu')
                                    ->table('tgu_tr_invoice_h_import as h')
                                    ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                                    ->where('h.retailer_code', $retailerCode)
                                    ->where('h.invoice_date', '>=', '2022-01-01')
                                    ->whereNull('d.inv_invoice_number')
                                    ->select(['h.invoice_number', 'h.net_value'])
                                    ->get();

                                $total = $gantunganInvoices->sum('net_value');
                                $jumlah = $gantunganInvoices->count();
                                
                                // Store for tooltip
                                $record->ar_data = [
                                    'hutang' => (float) $total,
                                    'jumlah_invoice' => $jumlah
                                ];
                                
                                return (float) $total;
                            } catch (\Throwable $e) {
                                return 0;
                            }
                        });
                    })
                    ->formatStateUsing(function ($state) {
                        if (!$state || $state <= 0) return 'Tidak Ada';
                        return 'Rp ' . number_format($state, 0, ',', '.');
                    })
                    ->color(function ($state) {
                        if (!$state || $state <= 0) return 'success';
                        if ($state >= 50000000) return 'danger';    // >= 50 juta
                        if ($state >= 10000000) return 'warning';   // >= 10 juta
                        return 'info';
                    })
                    ->icon(function ($state) {
                        if (!$state || $state <= 0) return 'heroicon-o-check-circle';
                        return 'heroicon-o-exclamation-triangle';
                    })
                    ->tooltip(function ($state, $record) {
                        if (!$state || $state <= 0) return 'Customer tidak memiliki gantungan';
                        $invoiceCount = $record->ar_data['jumlah_invoice'] ?? 1;
                        return "Gantungan: Rp " . number_format($state, 0, ',', '.') . 
                               " dari " . $invoiceCount . " invoice";
                    }),
            ])
            ->filters([
                SelectFilter::make('is_sku_valid')
                    ->label('Status SKU')
                    ->options([
                        1 => 'Valid',
                        0 => 'Tidak Valid',
                    ]),

                SelectFilter::make('is_stock_available')
                    ->label('Stock')
                    ->options([
                        1 => 'Cukup',
                        0 => 'Kurang',
                    ]),
                
                SelectFilter::make('is_duplicate_sku_by_name')
                    ->label('SKU Duplicate')
                    ->options([
                        1 => '🔶 Ada Duplicate',
                        0 => '✅ Tidak Duplicate',
                    ])
                    ->query(function ($query, $state) {
                        if ($state['value'] === '1') {
                            return $query->where('is_duplicate_sku_by_name', true);
                        } elseif ($state['value'] === '0') {
                            return $query->where('is_duplicate_sku_by_name', false);
                        }
                        return $query;
                    }),
                
                // SelectFilter::make('vendor_status')
                //     ->label('Status Vendor')
                //     ->options([
                //         'Closed' => 'Closed',
                //         'Rejected' => 'Rejected',
                //         'Draft' => 'Draft',
                //         'Credit Check' => 'Credit Check',
                //     ]),
            ])
            ->headerActions([
                Action::make('importHeaderDetail')
                    ->label('Import Header + Detail CSV')
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('success')
                    ->form([
                        Section::make('Import Vendor SO CSV Files')
                            ->description('Upload Vendor Sales Order Header dan Detail dalam satu proses')
                            ->schema([
                                FileUpload::make('header_file')
                                    ->label('Header CSV File')
                                    ->disk('local')
                                    ->directory('temp-imports')
                                    ->acceptedFileTypes(['text/csv', 'application/csv', 'text/plain'])
                                    ->maxSize(10240)
                                    ->required(),
                                FileUpload::make('detail_file')
                                    ->label('Detail CSV File')
                                    ->disk('local')
                                    ->directory('temp-imports')
                                    ->acceptedFileTypes(['text/csv', 'application/csv', 'text/plain'])
                                    ->maxSize(10240)
                                    ->required(),
                                Select::make('rec_areacode')
                                    ->label('Pilih Area Gudang')
                                    ->options(function () {
                                        $allowedAreas = array_keys(config('warehouse.area_rack_prefix', []));
                                        try {
                                            return \App\Models\SqlServer\MsCabang::query()
                                                ->select('cab_code', 'cab_desc')
                                                ->whereIn('cab_code', $allowedAreas)
                                                ->orderBy('cab_desc')
                                                ->get()
                                                ->mapWithKeys(fn($item) => [
                                                    $item->cab_code => $item->cab_code . ' - ' . $item->cab_desc
                                                ])
                                                ->toArray();
                                        } catch (\Throwable $e) {
                                            return config('warehouse.area_options', []);
                                        }
                                    })
                                    ->required()
                                    ->native(false)
                                    ->searchable()
                                    ->helperText('Area akan digunakan untuk generate invoice staging'),
                            ]),
                    ])
                    ->action(function (array $data) {
                        $importer = app(VendorSalesOrderImporterService::class);

                        try {
                            $headerFile = $data['header_file'];
                            $detailFile = $data['detail_file'];

                            if ($headerFile instanceof TemporaryUploadedFile) {
                                $headerPath = $headerFile->getRealPath();
                            } else {
                                $headerFile = is_array($headerFile) ? $headerFile[0] : $headerFile;
                                $headerPath = Storage::disk('local')->path($headerFile);
                            }

                            if ($detailFile instanceof TemporaryUploadedFile) {
                                $detailPath = $detailFile->getRealPath();
                            } else {
                                $detailFile = is_array($detailFile) ? $detailFile[0] : $detailFile;
                                $detailPath = Storage::disk('local')->path($detailFile);
                            }

                            if (!file_exists($headerPath)) {
                                throw new \Exception("Header file not found at: " . $headerPath);
                            }
                            if (!file_exists($detailPath)) {
                                throw new \Exception("Detail file not found at: " . $detailPath);
                            }

                            $areaCode = $data['rec_areacode'] ?? null;

                            $headerResult = $importer->importHeaderCsv($headerPath, $areaCode);
                            $detailResult = $importer->importDetailCsv($detailPath);

                            try {
                                if (is_string($headerFile)) {
                                    Storage::disk('local')->delete($headerFile);
                                }
                                if (is_string($detailFile)) {
                                    Storage::disk('local')->delete($detailFile);
                                }
                            } catch (\Exception $e) {
                                // Ignore cleanup errors
                            }

                            if ($headerResult['success'] && $detailResult['success']) {
                                Notification::make()
                                    ->title('Import Successful')
                                    ->body("Header: {$headerResult['imported']} imported, {$headerResult['updated']} updated. Detail: {$detailResult['imported']} imported, {$detailResult['updated']} updated.")
                                    ->success()
                                    ->send();
                            } else {
                                $errors = array_merge($headerResult['errors'] ?? [], $detailResult['errors'] ?? []);
                                Notification::make()
                                    ->title('Import Failed')
                                    ->body(implode("\n", array_slice($errors, 0, 5)))
                                    ->danger()
                                    ->send();
                            }
                        } catch (\Exception $e) {
                            Notification::make()
                                ->title('Import Error')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->modalWidth('2xl'),

                ImportAction::make('importHeader')
                    ->label('Import Header CSV')
                    ->importer(VendorSalesOrderHImporter::class)
                    ->icon('heroicon-o-arrow-up-tray')
                    ->color('primary')
                    ->before(function (ImportAction $action, $data) {
                        // Validate CSV file for trailing empty columns
                        $file = $data['file'] ?? null;
                        
                        if ($file && method_exists($file, 'getRealPath')) {
                            $filePath = $file->getRealPath();
                            
                            if (file_exists($filePath)) {
                                // Read first line (header)
                                $handle = fopen($filePath, 'r');
                                $header = fgets($handle);
                                fclose($handle);
                                
                                if ($header) {
                                    // Count trailing commas
                                    $trimmed = rtrim($header);
                                    $trailingCommas = strlen($header) - strlen(rtrim($header, ",\n\r"));
                                    
                                    if ($trailingCommas > 1) {
                                        Notification::make()
                                            ->title('❌ Format CSV Tidak Valid')
                                            ->body("File CSV memiliki {$trailingCommas} kolom kosong di akhir header. Maksimal 1 kolom kosong diperbolehkan.\n\nSolusi:\n1. Buka CSV di text editor (Notepad++)\n2. Hapus koma ekstra di akhir baris header\n3. Atau gunakan script clean-csv.php untuk membersihkan file")
                                            ->danger()
                                            ->persistent()
                                            ->duration(15000)
                                            ->send();
                                        
                                        $action->halt();
                                    }
                                }
                            }
                        }
                    }),

                Action::make('validateAll')
                    ->label('Validasi Lengkap')
                    ->icon('heroicon-o-shield-check')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi Data Lengkap?')
                    ->modalDescription('Proses ini akan mengecek: Toko valid, SO tidak duplikat, SKU & Stock valid (berdasarkan area yang dipilih).')
                    ->action(function () {
                        $userId = Auth::id();
                        // Validasi SEMUA SO user, bukan hanya yang NULL
                        $pending = VendorSalesOrderH::where('user_id', $userId)->get();

                        if ($pending->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada data untuk divalidasi')
                                ->warning()
                                ->send();
                            return;
                        }

                        $errors = ['retailer' => [], 'sku' => [], 'duplicate' => [], 'no_area' => []];
                        $retailerCodes = $pending->pluck('retailer_code')->unique()->filter()->toArray();
                        $soNumbers = $pending->pluck('sales_order_number')->unique()->filter()->toArray();

                        try {
                            $rcmRetailers = \App\Models\SqlServer\Retailer::whereIn('code', $retailerCodes)
                                ->get()->keyBy('code');

                            $existingSO = \App\Models\SqlServer\OrdertakeSalesH::whereIn('so_number', $soNumbers)
                                ->pluck('so_number')->toArray();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal connect ke SQL Server')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                            return;
                        }

                        foreach ($pending as $order) {
                            $updates = [];
                            $retailer = $rcmRetailers->get($order->retailer_code);
                            
                            if (!$retailer) {
                                $updates['is_retailer_valid'] = false;
                                $errors['retailer'][] = $order->retailer_code;
                            } else {
                                $updates['is_retailer_valid'] = true;
                            }

                            $isDuplicate = in_array($order->sales_order_number, $existingSO);
                            $updates['is_duplicate'] = $isDuplicate;
                            if ($isDuplicate) {
                                $errors['duplicate'][] = $order->sales_order_number;
                            }

                            // Validate SKU from details - menggunakan temp_stock_sku seperti SoHeadsTable
                            $details = $order->details;
                            $allSkuValid = true;
                            $validCount = 0;
                            $invalidCount = 0;
                            $totalStock = 0;
                            $totalQtyOrdered = 0;
                            $insufficientCount = 0;
                            
                            if ($details->isNotEmpty()) {
                                $skuList = $details->pluck('stock_keeping_unit')->unique()->filter()->toArray();
                                $areaCode = $order->rec_areacode;
                                
                                if (!empty($skuList) && $areaCode) {
                                    // Query stock dari temp_stock_sku - sama seperti SoHeadsTable (filter bisnis: Heinz)
                                    try {
                                        $skuListStr = collect($skuList)->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")->implode(',');
                                        $sql = "
                                            SELECT sku_order, stock_akhir
                                            FROM (
                                                SELECT sku_order, stock_akhir,
                                                    ROW_NUMBER() OVER (PARTITION BY sku_order, areacode, bisnis ORDER BY created_at DESC) AS RN
                                                FROM temp_stock_sku WITH (NOLOCK)
                                                WHERE sku_order IN ({$skuListStr})
                                                  AND areacode = '{$areaCode}'
                                                  AND bisnis = 'Heinz'
                                            ) sub WHERE sub.RN = 1
                                        ";
                                        $stockData = collect(DB::connection('sqlsrv_tgu')->select($sql))
                                            ->keyBy(fn($item) => strtolower(trim($item->sku_order)));
                                        
                                        foreach ($details as $detail) {
                                            $sku = strtolower(trim($detail->stock_keeping_unit ?? ''));
                                            $qtyOrdered = (float) ($detail->unit_quantity ?? 0);
                                            $totalQtyOrdered += $qtyOrdered;
                                            
                                            $stockRecord = $stockData->get($sku);
                                            $stock = $stockRecord ? (float) $stockRecord->stock_akhir : 0;
                                            $totalStock += $stock;
                                            
                                            // SKU valid jika ada stock > 0 (sama seperti SoHeadsTable)
                                            $isSkuValid = $stock > 0;
                                            $isStockSufficient = $stock >= $qtyOrdered;
                                            
                                            $detail->update([
                                                'is_sku_valid' => $isSkuValid,
                                                'is_stock_available' => $isStockSufficient,
                                                'available_stock' => $stock,
                                                'validation_message' => !$isSkuValid 
                                                    ? "SKU tidak tersedia di stok area {$areaCode}" 
                                                    : (!$isStockSufficient ? "Stok kurang: {$stock} < {$qtyOrdered}" : null),
                                            ]);
                                            
                                            if ($isSkuValid) {
                                                $validCount++;
                                                if (!$isStockSufficient) $insufficientCount++;
                                            } else {
                                                $invalidCount++;
                                                $allSkuValid = false;
                                                $errors['sku'][] = $detail->stock_keeping_unit;
                                            }
                                        }
                                        
                                        $updates['valid_sku_count'] = $validCount;
                                        $updates['invalid_sku_count'] = $invalidCount;
                                        $updates['available_stock'] = $totalStock;
                                        $updates['total_qty_ordered'] = $totalQtyOrdered;
                                        $updates['is_stock_sufficient'] = $insufficientCount === 0 && $totalStock >= $totalQtyOrdered;
                                        $updates['is_stock_valid'] = $updates['is_stock_sufficient'];
                                    } catch (\Throwable $e) {
                                        // Fallback ke ProductBusiness jika SQL Server error
                                        $validSkus = \App\Models\SqlServer\ProductBusiness::whereIn('SKU_Business', $skuList)
                                            ->pluck('SKU_Business')->toArray();
                                        foreach ($details as $detail) {
                                            $isValid = in_array($detail->stock_keeping_unit, $validSkus);
                                            $detail->update(['is_sku_valid' => $isValid]);
                                            if (!$isValid) {
                                                $allSkuValid = false;
                                                $errors['sku'][] = $detail->stock_keeping_unit;
                                            }
                                        }
                                    }
                                } elseif (!empty($skuList) && !$areaCode) {
                                    // No area set - skip stock validation, just check if SKU exists in ProductBusiness
                                    $validSkus = \App\Models\SqlServer\ProductBusiness::whereIn('SKU_Business', $skuList)
                                        ->pluck('SKU_Business')->toArray();
                                    foreach ($details as $detail) {
                                        $isValid = in_array($detail->stock_keeping_unit, $validSkus);
                                        $detail->update(['is_sku_valid' => $isValid]);
                                        if (!$isValid) {
                                            $allSkuValid = false;
                                            $errors['sku'][] = $detail->stock_keeping_unit;
                                        }
                                    }
                                    $errors['no_area'][] = $order->sales_order_number;
                                }
                            }
                            $updates['is_sku_valid'] = $allSkuValid;
                            $updates['validated_at'] = now();
                            $order->update($updates);
                        }

                        // Notifications
                        if (!empty($errors['retailer'])) {
                            Notification::make()
                                ->title("❌ Toko Tidak Valid (" . count(array_unique($errors['retailer'])) . ")")
                                ->body(implode(', ', array_slice(array_unique($errors['retailer']), 0, 5)))
                                ->danger()->send();
                        }
                        if (!empty($errors['duplicate'])) {
                            Notification::make()
                                ->title("⚠️ SO Duplikat (" . count($errors['duplicate']) . ")")
                                ->body(implode(', ', array_slice($errors['duplicate'], 0, 5)))
                                ->warning()->send();
                        }
                        if (!empty($errors['sku'])) {
                            Notification::make()
                                ->title("❌ SKU Tidak Valid (" . count(array_unique($errors['sku'])) . ")")
                                ->body(implode(', ', array_slice(array_unique($errors['sku']), 0, 5)))
                                ->danger()->send();
                        }
                        if (!empty($errors['no_area'])) {
                            Notification::make()
                                ->title("⚠️ Area Belum Diset (" . count($errors['no_area']) . " SO)")
                                ->body('Validasi stock dilewati karena area belum dipilih. Klik "Set Area" terlebih dahulu.')
                                ->warning()->send();
                        }
                        if (empty($errors['retailer']) && empty($errors['sku']) && empty($errors['duplicate']) && empty($errors['no_area'])) {
                            Notification::make()
                                ->title('✅ Validasi Sukses')
                                ->body('Semua data lolos validasi.')
                                ->success()->send();
                        }
                    }),

                Action::make('validateStockAR')
                    ->label('Validasi Stock & AR')
                    ->icon('heroicon-o-cube')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Cek stock tersedia dan gantungan (AR) retailer.')
                    ->action(function () {
                        $userId = Auth::id();
                        $pending = VendorSalesOrderH::where('user_id', $userId)
                            ->whereNotNull('rec_areacode')
                            ->where('is_retailer_valid', true)
                            ->get();

                        if ($pending->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada data untuk divalidasi')
                                ->body('Pastikan sudah import dengan area dan retailer valid.')
                                ->warning()->send();
                            return;
                        }

                        $service = new VendorSoValidationService();
                        $stockIssues = 0;
                        $arIssues = 0;

                        foreach ($pending as $order) {
                            $result = $service->validateSingle($order);
                            $order->refresh();
                            if ($order->is_stock_sufficient === false) $stockIssues++;
                            if ($order->has_gantungan) $arIssues++;
                        }

                        if ($stockIssues > 0) {
                            Notification::make()
                                ->title("⚠️ Stock Kurang ({$stockIssues})")
                                ->warning()->send();
                        }
                        if ($arIssues > 0) {
                            Notification::make()
                                ->title("🔴 Ada Gantungan ({$arIssues})")
                                ->danger()->send();
                        }
                        if ($stockIssues === 0 && $arIssues === 0) {
                            Notification::make()
                                ->title("✅ Stock & AR OK")
                                ->success()->send();
                        }
                    }),

                Action::make('generateInvoices')
                    ->label('Generate & Kirim Invoice')
                    ->icon('heroicon-o-document-plus')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalDescription('Generate invoice untuk SO yang lolos validasi dan langsung kirim ke staging.')
                    ->action(function () {
                        $userId = Auth::id();
                        $orders = VendorSalesOrderH::where('user_id', $userId)
                            ->where('invoice_status', 'PENDING')
                            ->whereNotNull('rec_areacode')
                            ->get();

                        if ($orders->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada data untuk di-generate')
                                ->warning()->send();
                            return;
                        }

                        $service = new InvoiceGeneratorService();
                        $success = 0;
                        $failed = 0;
                        $errors = [];

                        foreach ($orders as $order) {
                            // Validasi dulu
                            $validation = $service->validateBeforeGenerate($order);
                            
                            if (!$validation['valid']) {
                                $failed++;
                                $errors[$order->sales_order_number] = $validation['errors'];
                                continue;
                            }

                            try {
                                $service->generateFromVendorSO($order);
                                $success++;
                            } catch (\Throwable $e) {
                                $failed++;
                                $errors[$order->sales_order_number] = [$e->getMessage()];
                            }
                        }

                        // Notification berdasarkan hasil
                        if ($success > 0) {
                            Notification::make()
                                ->title("✅ {$success} Invoice Berhasil Dikirim")
                                ->success()->send();
                        }
                        
                        if ($failed > 0) {
                            $errorMsg = collect($errors)->map(fn($errs, $so) => "{$so}: " . implode(', ', $errs))->take(5)->implode("\n");
                            Notification::make()
                                ->title("❌ {$failed} SO Gagal Generate")
                                ->body($errorMsg)
                                ->danger()
                                ->persistent()
                                ->send();
                        }
                    }),

                Action::make('generateReadyInvoices')
                    ->label('Generate Ready (Draft Siap Kirim)')
                    ->icon('heroicon-o-bolt')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Generate invoice ke tabel Ready (jalur langsung siap kirim).')
                    ->action(function () {
                        $userId = Auth::id();
                        $orders = VendorSalesOrderH::where('user_id', $userId)
                            ->where('invoice_status', 'PENDING')
                            ->whereNotNull('rec_areacode')
                            ->get();

                        if ($orders->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada data untuk di-generate')
                                ->warning()
                                ->send();
                            return;
                        }

                        $service = new InvoiceReadyGeneratorService();
                        $success = 0;
                        $failed = 0;
                        $errors = [];

                        foreach ($orders as $order) {
                            $validation = $service->validateBeforeGenerate($order);

                            if (!$validation['valid']) {
                                $failed++;
                                $errors[$order->sales_order_number] = $validation['errors'];
                                continue;
                            }

                            try {
                                $service->generateFromVendorSO($order);
                                $success++;
                            } catch (\Throwable $e) {
                                $failed++;
                                $errors[$order->sales_order_number] = [$e->getMessage()];
                            }
                        }

                        if ($success > 0) {
                            Notification::make()
                                ->title("✅ {$success} Invoice Ready Berhasil Dibuat")
                                ->success()->send();
                        }

                        if ($failed > 0) {
                            $errorMsg = collect($errors)->map(fn($errs, $so) => "{$so}: " . implode(', ', $errs))->take(5)->implode("\n");
                            Notification::make()
                                ->title("❌ {$failed} SO Gagal Generate Ready")
                                ->body($errorMsg)
                                ->danger()
                                ->persistent()
                                ->send();
                        }
                    }),

                Action::make('setAreaAll')
                    ->label('Set Area')
                    ->icon('heroicon-o-map-pin')
                    ->color('gray')
                    ->form([
                        \Filament\Forms\Components\Select::make('rec_areacode')
                            ->label('Pilih Area Gudang')
                            ->options(function () {
                                $allowedAreas = array_keys(config('warehouse.area_rack_prefix', []));
                                try {
                                    return \App\Models\SqlServer\MsCabang::query()
                                        ->select('cab_code', 'cab_desc')
                                        ->whereIn('cab_code', $allowedAreas)
                                        ->orderBy('cab_desc')
                                        ->get()
                                        ->mapWithKeys(fn($item) => [
                                            $item->cab_code => $item->cab_code . ' - ' . $item->cab_desc
                                        ])
                                        ->toArray();
                                } catch (\Throwable $e) {
                                    return [];
                                }
                            })
                            ->required()
                            ->native(false)
                            ->searchable()
                            ->helperText(function () {
                                $currentArea = VendorSalesOrderH::where('user_id', Auth::id())
                                    ->whereNotNull('rec_areacode')
                                    ->orderByDesc('updated_at')
                                    ->value('rec_areacode');
                                return $currentArea ? "Area saat ini: {$currentArea}" : 'Area saat ini: belum dipilih';
                            })
                            ->default(function () {
                                return VendorSalesOrderH::where('user_id', Auth::id())
                                    ->whereNotNull('rec_areacode')
                                    ->orderByDesc('updated_at')
                                    ->value('rec_areacode');
                            }),
                    ])
                    ->action(function (array $data) {
                        $userId = Auth::id();
                        $areaCode = $data['rec_areacode'];
                        $comCode = null;
                        
                        try {
                            $cabang = \App\Models\SqlServer\MsCabang::where('cab_code', $areaCode)->first();
                            if ($cabang) $comCode = $cabang->cab_desc;
                        } catch (\Throwable $e) {}

                        // Update semua SO milik user (override area)
                        $count = VendorSalesOrderH::where('user_id', $userId)
                            ->update([
                                'rec_areacode' => $areaCode,
                                'rec_comcode' => $comCode,
                                // Reset stock validation agar bisa di-run ulang
                                'is_sku_valid' => null,
                                'is_stock_valid' => null,
                                'is_stock_sufficient' => null,
                                'available_stock' => null,
                                'validated_at' => null,
                            ]);

                        // Reset juga detail records
                        VendorSalesOrderD::whereHas('header', fn($q) => $q->where('user_id', $userId)->where('rec_areacode', $areaCode))
                            ->update([
                                'is_sku_valid' => null,
                                'is_stock_available' => null,
                                'available_stock' => null,
                            ]);

                        Notification::make()
                            ->title("Area diset ke {$areaCode}")
                            ->body("{$count} SO diupdate. Silakan jalankan 'Validasi Lengkap' untuk cek stock.")
                            ->success()->send();
                    }),

                Action::make('deleteAll')
                    ->label('Hapus Semua')
                    ->icon('heroicon-o-trash')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->action(function () {
                        $userId = Auth::id();
                        $count = VendorSalesOrderH::where('user_id', $userId)->count();
                        VendorSalesOrderH::where('user_id', $userId)->delete();
                        Notification::make()
                            ->title("{$count} data dihapus")
                            ->success()->send();
                    }),
            ])
            ->recordActions([
                ViewAction::make()
                    ->url(fn ($record) => SalesOrderHResource::getUrl('view', ['record' => $record->header->id])),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    BulkAction::make('generateInvoicesSelected')
                        ->label('Generate & Kirim Invoice')
                        ->icon('heroicon-o-document-plus')
                        ->color('success')
                        ->requiresConfirmation()
                        ->modalDescription('Generate invoice untuk SO yang dipilih dan langsung kirim ke staging.')
                        ->action(function (Collection $records) {
                            // Get unique header IDs from selected detail records
                            $headerIds = $records->pluck('vendor_sales_order_h_id')->unique();
                            
                            $orders = VendorSalesOrderH::whereIn('id', $headerIds)
                                ->where('invoice_status', 'PENDING')
                                ->whereNotNull('rec_areacode')
                                ->get();

                            if ($orders->isEmpty()) {
                                Notification::make()
                                    ->title('Tidak ada SO yang valid untuk di-generate')
                                    ->body('Pastikan SO memiliki area dan belum pernah di-generate.')
                                    ->warning()->send();
                                return;
                            }

                            $service = new InvoiceGeneratorService();
                            $success = 0;
                            $failed = 0;
                            $errors = [];

                            foreach ($orders as $order) {
                                // Validasi dulu
                                $validation = $service->validateBeforeGenerate($order);
                                
                                if (!$validation['valid']) {
                                    $failed++;
                                    $errors[$order->sales_order_number] = $validation['errors'];
                                    continue;
                                }

                                try {
                                    $service->generateFromVendorSO($order);
                                    $success++;
                                } catch (\Throwable $e) {
                                    $failed++;
                                    $errors[$order->sales_order_number] = [$e->getMessage()];
                                }
                            }

                            // Notification berdasarkan hasil
                            if ($success > 0) {
                                Notification::make()
                                    ->title("✅ {$success} Invoice Berhasil Dikirim")
                                    ->success()->send();
                            }
                            
                            if ($failed > 0) {
                                $errorMsg = collect($errors)->map(fn($errs, $so) => "{$so}: " . implode(', ', $errs))->take(5)->implode("\n");
                                Notification::make()
                                    ->title("❌ {$failed} SO Gagal Generate")
                                    ->body($errorMsg)
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),

                    BulkAction::make('generateReadySelected')
                        ->label('Generate Ready (Draft Siap Kirim)')
                        ->icon('heroicon-o-bolt')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('Generate invoice ke tabel Ready untuk SO yang dipilih.')
                        ->action(function (Collection $records) {
                            $headerIds = $records->pluck('vendor_sales_order_h_id')->unique();

                            $orders = VendorSalesOrderH::whereIn('id', $headerIds)
                                ->where('invoice_status', 'PENDING')
                                ->whereNotNull('rec_areacode')
                                ->get();

                            if ($orders->isEmpty()) {
                                Notification::make()
                                    ->title('Tidak ada SO yang valid untuk di-generate')
                                    ->body('Pastikan SO memiliki area dan belum pernah di-generate.')
                                    ->warning()->send();
                                return;
                            }

                            $service = new InvoiceReadyGeneratorService();
                            $success = 0;
                            $failed = 0;
                            $errors = [];

                            foreach ($orders as $order) {
                                $validation = $service->validateBeforeGenerate($order);

                                if (!$validation['valid']) {
                                    $failed++;
                                    $errors[$order->sales_order_number] = $validation['errors'];
                                    continue;
                                }

                                try {
                                    $service->generateFromVendorSO($order);
                                    $success++;
                                } catch (\Throwable $e) {
                                    $failed++;
                                    $errors[$order->sales_order_number] = [$e->getMessage()];
                                }
                            }

                            if ($success > 0) {
                                Notification::make()
                                    ->title("✅ {$success} Invoice Ready Berhasil Dibuat")
                                    ->success()->send();
                            }

                            if ($failed > 0) {
                                $errorMsg = collect($errors)->map(fn($errs, $so) => "{$so}: " . implode(', ', $errs))->take(5)->implode("\n");
                                Notification::make()
                                    ->title("❌ {$failed} SO Gagal Generate Ready")
                                    ->body($errorMsg)
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
