<?php

namespace App\Filament\Resources\SalesOrderHS\Tables;

use App\Filament\Imports\VendorSalesOrderDImporter;
use App\Filament\Imports\VendorSalesOrderHImporter;
use App\Filament\Resources\SalesOrderHS\SalesOrderHResource;
use App\Models\VendorSalesOrderD;
use App\Models\VendorSalesOrderH;
use App\Services\InvoiceGeneratorService;
use App\Services\InvoiceReadyGeneratorService;
use App\Services\VendorSalesOrderImporterService;
use App\Services\VendorSoValidationService;
use App\Services\VendorSkuRejectionService;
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
                        $badges = [];
                        
                        // Check if special retail (toko spesial) - tampilkan di atas
                        $retailerCode = $header->retailer_code;
                        if (!empty($retailerCode)) {
                            $cacheKey = 'special_retail_' . md5($retailerCode);
                            $isSpecial = Cache::remember($cacheKey, 300, function () use ($retailerCode) {
                                try {
                                    $retailer = \App\Models\SqlServer\Retailer::where('code', trim($retailerCode))->first();
                                    return $retailer && $retailer->special_retail == 1;
                                } catch (\Throwable $e) {
                                    return false;
                                }
                            });
                            if ($isSpecial) {
                                $badges[] = '⭐ Toko Spesial';
                            }
                        }
                        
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
                        
                        // Check deprecated/replaced SKU
                        if ($header->has_deprecated_sku) {
                            $depCount = $header->deprecated_sku_count ?? 0;
                            $issues[] = '🟠 ' . $depCount . ' SKU sudah tidak aktif';
                        }
                        
                        // Check duplicate SO - BLOCKING
                        if ($header->is_duplicate) {
                            $issues[] = '🚫 SO duplikat';
                        }
                        
                        // Check minimum order value (55.000) - BLOCKING
                        $totalNetValue = VendorSalesOrderD::where('sales_order_number', $record->sales_order_number)->sum('line_net_value');
                        if ($totalNetValue > 0 && $totalNetValue < 55000) {
                            $formatted = number_format($totalNetValue, 0, ',', '.');
                            $issues[] = "🚫 Order Rp {$formatted} < Min 55rb";
                        }
                        
                        // Check AR/Gantungan - BLOCKING - dengan cache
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
                            $issues[] = '🚫 Gantungan Rp ' . $gantunganFormatted;
                        }
                        
                        // Build result - badges first, then issues
                        $result = [];
                        
                        // Add badges (toko spesial, etc.)
                        if (!empty($badges)) {
                            $result = array_merge($result, $badges);
                        }
                        
                        // If no issues, show success
                        if (empty($issues)) {
                            // Check apakah sudah pernah divalidasi
                            if ($header->validated_at !== null) {
                                $result[] = '✅ Semua validasi OK';
                            } else {
                                $result[] = '⚪ Belum divalidasi';
                            }
                        } else {
                            $result = array_merge($result, $issues);
                        }
                        
                        return implode(' • ', $result);
                    }),
            ])
            ->defaultGroup('sales_order_number')
            ->collapsedGroupsByDefault()
            ->groupingSettingsInDropdownOnDesktop()
            ->columns([
                TextColumn::make('sales_order_number')
                    ->label('SO Number')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('stock_keeping_unit')
                    ->label('SKU')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->color(function ($record) {
                        if ($record->is_sku_valid === false) return 'danger';
                        if ($record->is_deprecated_sku) return 'warning';
                        if ($record->is_duplicate_sku_by_name) return 'warning';
                        
                        // Real-time check untuk deprecated SKU
                        $header = $record->header;
                        $business = $header?->preferred_unit_bisnis ?? 'Heinz';
                        $sku = strtolower(trim($record->stock_keeping_unit ?? ''));
                        
                        if (!empty($sku)) {
                            $cacheKey = "deprecated_color_{$sku}_{$business}";
                            $isDeprecated = Cache::remember($cacheKey, 60, function () use ($sku, $business) {
                                return \App\Models\SkuReplacement::active()
                                    ->forBusiness($business)
                                    ->whereRaw('LOWER(TRIM(old_sku)) = ?', [$sku])
                                    ->exists();
                            });
                            if ($isDeprecated) return 'warning';
                        }
                        
                        return null;
                    })
                    ->tooltip(function ($record) {
                        if ($record->is_sku_valid === false) {
                            return 'SKU tidak ditemukan di master produk (ProductBusiness)';
                        }
                        if ($record->is_deprecated_sku) {
                            $message = $record->deprecated_sku_message ?? 'SKU sudah tidak aktif';
                            $replacement = $record->replacement_sku;
                            if ($replacement) {
                                return "⚠️ {$message}\n\n👉 Klik SKU untuk perbaiki ke: {$replacement}";
                            }
                            return "⚠️ {$message}";
                        }
                        if ($record->is_duplicate_sku_by_name) {
                            $correctSku = $record->suggested_correct_sku;
                            $productName = $record->product_name_from_master;
                            return "⚠️ SKU Duplicate!\nProduk: {$productName}\nSKU yang disarankan: {$correctSku}\n\n👉 Klik SKU untuk perbaiki";
                        }
                        
                        // Real-time check untuk tooltip deprecated
                        $header = $record->header;
                        $business = $header?->preferred_unit_bisnis ?? 'Heinz';
                        $sku = strtolower(trim($record->stock_keeping_unit ?? ''));
                        
                        if (!empty($sku)) {
                            $cacheKey = "deprecated_tooltip_{$sku}_{$business}";
                            $replacement = Cache::remember($cacheKey, 60, function () use ($sku, $business) {
                                return \App\Models\SkuReplacement::active()
                                    ->forBusiness($business)
                                    ->whereRaw('LOWER(TRIM(old_sku)) = ?', [$sku])
                                    ->first();
                            });
                            
                            if ($replacement) {
                                $statusLabel = match($replacement->status) {
                                    'replaced' => 'digantikan',
                                    'discontinued' => 'dihentikan',
                                    default => 'tidak aktif'
                                };
                                $message = "SKU sudah {$statusLabel}";
                                if ($replacement->new_sku) {
                                    return "⚠️ {$message}. Gunakan SKU: {$replacement->new_sku}\n\n👉 Klik 'Edit SKU' untuk perbaiki";
                                }
                                return "⚠️ {$message}";
                            }
                        }
                        
                        return null;
                    })
                    ->badge(function ($record) {
                        if ($record->is_duplicate_sku_by_name || $record->is_deprecated_sku) {
                            return true;
                        }
                        
                        // Real-time check untuk badge
                        $header = $record->header;
                        $business = $header?->preferred_unit_bisnis ?? 'Heinz';
                        $sku = strtolower(trim($record->stock_keeping_unit ?? ''));
                        
                        if (!empty($sku)) {
                            $cacheKey = "deprecated_badge_{$sku}_{$business}";
                            return Cache::remember($cacheKey, 60, function () use ($sku, $business) {
                                return \App\Models\SkuReplacement::active()
                                    ->forBusiness($business)
                                    ->whereRaw('LOWER(TRIM(old_sku)) = ?', [$sku])
                                    ->exists();
                            });
                        }
                        
                        return false;
                    })
                    ->action(
                        TableAction::make('editSku')
                            ->icon('heroicon-o-pencil-square')
                            ->color('warning')
                            ->form(function ($record) {
                                $isDeprecated = $record->is_deprecated_sku;
                                $isDuplicate = $record->is_duplicate_sku_by_name;
                                
                                // Build form schema based on issue type
                                $schema = [];
                                
                                // Info section based on issue type
                                if ($isDeprecated) {
                                    $deprecatedMsg = $record->deprecated_sku_message ?? 'SKU sudah tidak aktif';
                                    $replacementSku = $record->replacement_sku;
                                    
                                    $infoContent = "⚠️ **SKU Deprecated**\n\n{$deprecatedMsg}";
                                    if ($replacementSku) {
                                        $infoContent .= "\n\n✅ SKU Pengganti yang disarankan: **{$replacementSku}**";
                                    }
                                    
                                    $schema[] = Placeholder::make('deprecated_info')
                                        ->label('Info SKU Deprecated')
                                        ->content(new HtmlString(nl2br($infoContent)));
                                } elseif ($isDuplicate) {
                                    $schema[] = Placeholder::make('current_info')
                                        ->label('Info Duplikasi')
                                        ->content(fn () => "⚠️ Produk: **{$record->product_name_from_master}**\n\nDitemukan multiple SKU untuk produk yang sama dalam SO ini.");
                                }
                                
                                // Current SKU (read-only)
                                $schema[] = TextInput::make('current_sku')
                                    ->label('SKU Sekarang')
                                    ->default($record->stock_keeping_unit)
                                    ->disabled()
                                    ->dehydrated(false);
                                
                                // New SKU selection
                                $schema[] = Select::make('new_sku')
                                    ->label('Ubah ke SKU')
                                    ->options(function () use ($record, $isDeprecated) {
                                        $options = [];
                                        
                                        // Prioritas: Replacement SKU dari master deprecated
                                        if ($isDeprecated && $record->replacement_sku) {
                                            $options[$record->replacement_sku] = $record->replacement_sku . ' ✅ (SKU Pengganti)';
                                        }
                                        
                                        // Suggest correct SKU for duplicate
                                        if ($record->suggested_correct_sku && $record->suggested_correct_sku !== $record->replacement_sku) {
                                            $options[$record->suggested_correct_sku] = $record->suggested_correct_sku . ' (Disarankan)';
                                        }
                                        
                                        // Add current SKU as option
                                        $options[$record->stock_keeping_unit] = $record->stock_keeping_unit . ' (Saat ini)';
                                        
                                        // Find other SKUs with same product name in this SO
                                        if ($record->product_name_from_master) {
                                            $otherSkus = VendorSalesOrderD::where('vendor_sales_order_h_id', $record->vendor_sales_order_h_id)
                                                ->where('product_name_from_master', $record->product_name_from_master)
                                                ->where('id', '!=', $record->id)
                                                ->pluck('stock_keeping_unit', 'stock_keeping_unit')
                                                ->toArray();
                                            
                                            $options = array_merge($options, $otherSkus);
                                        }
                                        
                                        return $options;
                                    })
                                    ->searchable()
                                    ->required()
                                    ->default(function () use ($record, $isDeprecated) {
                                        // Default ke replacement SKU jika deprecated
                                        if ($isDeprecated && $record->replacement_sku) {
                                            return $record->replacement_sku;
                                        }
                                        return $record->suggested_correct_sku ?? $record->stock_keeping_unit;
                                    })
                                    ->helperText('Pilih SKU yang benar atau ketik manual SKU baru');
                                
                                // Note
                                $schema[] = Placeholder::make('note')
                                    ->label('Catatan')
                                    ->content('Setelah SKU diubah, sistem akan re-validasi stock untuk SKU yang baru.');
                                
                                return [
                                    Section::make()->schema($schema),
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
                                
                                // Get product name for new SKU from master
                                $header = $record->header;
                                $preferredBusiness = $header?->preferred_unit_bisnis ?? 'Heinz';
                                $newProductName = null;
                                
                                try {
                                    $product = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $newSku)
                                        ->where('Business', $preferredBusiness)
                                        ->first();
                                    $newProductName = $product?->SKU_description;
                                } catch (\Throwable $e) {
                                    // Ignore error
                                }
                                
                                // Update SKU and clear deprecated flags
                                $updateData = [
                                    'stock_keeping_unit' => $newSku,
                                    'is_deprecated_sku' => false,
                                    'replacement_sku' => null,
                                    'deprecated_sku_message' => null,
                                    'is_duplicate_sku_by_name' => false,
                                    'suggested_correct_sku' => null,
                                ];
                                
                                if ($newProductName) {
                                    $updateData['product_name_from_master'] = $newProductName;
                                }
                                
                                $record->update($updateData);
                                
                                // Re-validate untuk check stock dengan SKU baru
                                if ($header) {
                                    $service = new VendorSoValidationService();
                                    
                                    // Revalidate stock if area is set
                                    if ($header->rec_areacode) {
                                        $service->validateSingle($header);
                                    }
                                }
                                
                                Notification::make()
                                    ->title('✅ SKU Berhasil Diubah')
                                    ->body("SKU diubah dari {$oldSku} → {$newSku}" . ($newProductName ? "\nProduk: {$newProductName}" : ''))
                                    ->success()
                                    ->duration(5000)
                                    ->send();
                                
                                Log::info("Manual SKU correction", [
                                    'detail_id' => $record->id,
                                    'old_sku' => $oldSku,
                                    'new_sku' => $newSku,
                                    'product' => $newProductName,
                                    'reason' => $record->is_deprecated_sku ? 'deprecated_sku' : 'duplicate_sku',
                                    'user_id' => Auth::id(),
                                ]);
                            })
                            ->modalHeading(fn ($record) => $record->is_deprecated_sku ? 'Edit SKU Deprecated' : 'Edit SKU Duplicate')
                            ->modalWidth('lg')
                            ->hidden(function ($record) {
                                // Show jika ada flag deprecated atau duplicate
                                if ($record->is_duplicate_sku_by_name || $record->is_deprecated_sku) {
                                    return false;
                                }
                                
                                // Real-time check: cek langsung ke master sku_replacements
                                $header = $record->header;
                                $business = $header?->preferred_unit_bisnis ?? 'Heinz';
                                $sku = strtolower(trim($record->stock_keeping_unit ?? ''));
                                
                                if (empty($sku)) {
                                    return true;
                                }
                                
                                // Cache untuk performa - cek apakah SKU ada di sku_replacements (dengan atau tanpa new_sku)
                                $cacheKey = "deprecated_action_check_{$sku}_{$business}";
                                return !Cache::remember($cacheKey, 60, function () use ($sku, $business) {
                                    return \App\Models\SkuReplacement::active()
                                        ->forBusiness($business)
                                        ->whereRaw('LOWER(TRIM(old_sku)) = ?', [$sku])
                                        ->exists();
                                });
                            })
                    ),

                TextColumn::make('product_name_from_master')
                    ->label('Nama Produk')
                    ->state(function ($record) {
                        // Selalu ambil langsung dari ProductBusiness untuk akurasi
                        $header = $record->header;
                        $preferredBusiness = $header?->preferred_unit_bisnis ?? 'Heinz';
                        
                        $cacheKey = 'product_name_live_' . md5($record->stock_keeping_unit . '_' . $preferredBusiness);
                        return Cache::remember($cacheKey, 60, function () use ($record, $preferredBusiness) {
                            try {
                                $product = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $record->stock_keeping_unit)
                                    ->where('Business', $preferredBusiness)
                                    ->first();
                                return $product?->SKU_description ?? '-';
                            } catch (\Throwable $e) {
                                return $record->product_name_from_master ?? '-';
                            }
                        });
                    })
                    ->limit(35)
                    ->tooltip(fn ($state) => $state)
                    ->description(function ($record) {
                        // Tampilkan Business unit sebagai subtitle
                        $header = $record->header;
                        $business = $header?->preferred_unit_bisnis;
                        return $business ? "Business: {$business}" : null;
                    })
                    ->searchable(),

                TextColumn::make('header.retailer_code')
                    ->label('Kode Toko')
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->color(fn ($record) => $record->header?->is_retailer_valid === false ? 'danger' : null)
                    ->badge(fn ($record) => $record->header?->is_retailer_valid === false)
                    ->tooltip(fn ($record) => $record->header?->is_retailer_valid === false 
                        ? 'Kode toko tidak ditemukan di master retailer' 
                        : null),

                TextColumn::make('retailer_name')
                    ->label('Nama Toko')
                    ->state(function ($record) {
                        $header = $record->header;
                        if (!$header || !$header->retailer_code) return '-';
                        
                        $cacheKey = 'retailer_name_col_' . md5(trim($header->retailer_code));
                        return Cache::remember($cacheKey, 300, function () use ($header) {
                            try {
                                $retailer = \App\Models\SqlServer\Retailer::where('code', trim($header->retailer_code))->first();
                                return $retailer?->business_name ?? '-';
                            } catch (\Throwable $e) {
                                return '-';
                            }
                        });
                    })
                    ->wrap()
                    ->toggleable(isToggledHiddenByDefault: false)
                    ->limit(30)
                    ->tooltip(fn ($state) => $state !== '-' ? $state : null)
                    ->icon(function ($record) {
                        // Check if special retail
                        $header = $record->header;
                        if (!$header || !$header->retailer_code) return null;
                        
                        $cacheKey = 'special_retail_icon_' . md5(trim($header->retailer_code));
                        $isSpecial = Cache::remember($cacheKey, 300, function () use ($header) {
                            try {
                                $retailer = \App\Models\SqlServer\Retailer::where('code', trim($header->retailer_code))->first();
                                return $retailer && $retailer->special_retail == 1;
                            } catch (\Throwable $e) {
                                return false;
                            }
                        });
                        
                        return $isSpecial ? 'heroicon-o-star' : null;
                    })
                    ->iconColor('warning'),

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
                    ->state(function ($record) {
                        $areaCode = $record->header?->rec_areacode;
                        if (!$areaCode) return '-';
                        
                        // Get cab_desc from ms_cabang
                        $cacheKey = 'cab_desc_' . md5($areaCode);
                        $cabDesc = Cache::remember($cacheKey, 300, function () use ($areaCode) {
                            try {
                                $cabang = \App\Models\SqlServer\MsCabang::where('cab_code', $areaCode)->first();
                                return $cabang?->cab_desc ?? null;
                            } catch (\Throwable $e) {
                                return null;
                            }
                        });
                        
                        if ($cabDesc) {
                            return $areaCode . "\n" . $cabDesc;
                        }
                        return $areaCode;
                    })
                    ->html()
                    ->formatStateUsing(function ($state) {
                        if (!$state || $state === '-') return '-';
                        
                        $parts = explode("\n", $state);
                        if (count($parts) === 2) {
                            return '<span class="font-medium">' . e($parts[0]) . '</span><br><span class="text-xs text-gray-500">' . e($parts[1]) . '</span>';
                        }
                        return e($state);
                    }),

                TextColumn::make('unit_bisnis')
                    ->label('Unit Bisnis')
                    ->sortable()
                    ->toggleable()
                    ->badge()
                    ->state(fn ($record) => $record->header?->preferred_unit_bisnis ?? 'Heinz')
                    ->color(function ($state) {
                        return match(strtolower($state)) {
                            'heinz' => 'success',
                            'kraft' => 'info',
                            'abc' => 'warning',
                            default => 'gray',
                        };
                    }),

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

                TextColumn::make('header.import_filename')
                    ->label('File Import')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->searchable()
                    ->sortable()
                    ->copyable()
                    ->badge()
                    ->color('info')
                    ->icon('heroicon-o-document-arrow-up')
                    ->placeholder('Manual Entry')
                    ->tooltip(function ($state) {
                        if (!$state) return 'Data ini tidak diimport dari CSV';
                        return "Diimport dari file: {$state}";
                    }),
            ])
            ->filters([
                SelectFilter::make('preferred_unit_bisnis')
                    ->label('Unit Bisnis')
                    ->options([
                        'Heinz' => 'Heinz',
                    ])
                    ->query(function ($query, $state) {
                        if ($state['value']) {
                            return $query->whereHas('header', function ($q) use ($state) {
                                $q->where('preferred_unit_bisnis', $state['value']);
                            });
                        }
                        return $query;
                    })
                    ->default('Heinz'),
                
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
                
                SelectFilter::make('is_deprecated_sku')
                    ->label('SKU Deprecated')
                    ->options([
                        1 => '🟠 Ada Deprecated',
                        0 => '✅ Tidak Deprecated',
                    ])
                    ->query(function ($query, $state) {
                        if ($state['value'] === '1') {
                            return $query->where('is_deprecated_sku', true);
                        } elseif ($state['value'] === '0') {
                            return $query->where('is_deprecated_sku', false);
                        }
                        return $query;
                    }),
                
                SelectFilter::make('vendor_status')
                    ->label('Status Vendor')
                    ->options([
                        'Closed' => 'Closed',
                        'Rejected' => 'Rejected',
                        'Sent' => 'Sent',
                        'Draft' => 'Draft',
                    ])
                    ->query(function ($query, $state) {
                        if ($state['value']) {
                            return $query->whereHas('header', function ($q) use ($state) {
                                $q->where('vendor_status', $state['value']);
                            });
                        }
                        return $query;
                    }),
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
                                    ->acceptedFileTypes([
                                        'text/csv',
                                        'application/csv',
                                        'text/plain',
                                        'application/vnd.ms-excel'
                                    ])
                                    ->maxSize(10240)
                                    ->storeFileNamesIn('header_file_name')
                                    ->getUploadedFileNameForStorageUsing(
                                        fn (TemporaryUploadedFile $file): string => $file->getClientOriginalName()
                                    )
                                    ->required(),
                                FileUpload::make('detail_file')
                                    ->label('Detail CSV File')
                                    ->disk('local')
                                    ->directory('temp-imports')
                                    ->acceptedFileTypes([
                                        'text/csv',
                                        'application/csv',
                                        'text/plain',
                                        'application/vnd.ms-excel'
                                    ])
                                    ->maxSize(10240)
                                    ->storeFileNamesIn('detail_file_name')
                                    ->getUploadedFileNameForStorageUsing(
                                        fn (TemporaryUploadedFile $file): string => $file->getClientOriginalName()
                                    )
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
                                Select::make('preferred_unit_bisnis')
                                    ->label('Unit Bisnis')
                                    ->options([
                                        'Heinz' => 'Heinz',
                                        'Kraft' => 'Kraft',
                                        'ABC' => 'ABC',
                                    ])
                                    ->default('Heinz')
                                    ->required()
                                    ->native(false)
                                    ->helperText('Unit bisnis akan digunakan untuk filter SKU dan stock yang sesuai'),
                            ]),
                    ])
                    ->action(function (array $data) {
                        $importer = app(VendorSalesOrderImporterService::class);

                        try {
                            $headerFile = $data['header_file'];
                            $detailFile = $data['detail_file'];
                            
                            // Capture original filenames - sekarang file disimpan dengan nama asli
                            $headerFilename = $data['header_file_name'] ?? null;
                            $detailFilename = $data['detail_file_name'] ?? null;
                            
                            // ================================================
                            // STEP 1: VALIDASI FORMAT CSV DULU!
                            // ================================================
                            
                            // Get file paths for validation
                            $headerPathForValidation = $headerFile instanceof TemporaryUploadedFile 
                                ? $headerFile->getRealPath() 
                                : Storage::disk('local')->path(is_array($headerFile) ? $headerFile[0] : $headerFile);
                            
                            $detailPathForValidation = $detailFile instanceof TemporaryUploadedFile 
                                ? $detailFile->getRealPath() 
                                : Storage::disk('local')->path(is_array($detailFile) ? $detailFile[0] : $detailFile);
                            
                            // Validate Header CSV format
                            if (file_exists($headerPathForValidation)) {
                                $handle = fopen($headerPathForValidation, 'r');
                                $headerLine = fgets($handle);
                                fclose($handle);
                                
                                if ($headerLine) {
                                    $headers = str_getcsv(trim($headerLine));
                                    $validation = VendorSalesOrderHImporter::validateCsvHeaders($headers);
                                    
                                    if (!$validation['valid']) {
                                        $formatInfo = VendorSalesOrderHImporter::getFormatInfo();
                                        $errorDetails = implode("\n", $validation['errors']);
                                        
                                        Notification::make()
                                            ->title('⛔ Format Header CSV Tidak Sesuai - Import Dibatalkan')
                                            ->body("**File:** Header CSV\n\n**Error:** {$errorDetails}\n\n**Format yang diharapkan:** {$formatInfo['name']} v{$formatInfo['version']}\n**Terakhir diverifikasi:** {$formatInfo['last_verified']}\n\n⚠️ Hubungi developer jika format vendor berubah.")
                                            ->danger()
                                            ->persistent()
                                            ->send();
                                        
                                        return; // STOP - jangan lanjutkan import
                                    }
                                }
                            }
                            
                            // Validate Detail CSV format
                            if (file_exists($detailPathForValidation)) {
                                $handle = fopen($detailPathForValidation, 'r');
                                $headerLine = fgets($handle);
                                fclose($handle);
                                
                                if ($headerLine) {
                                    $headers = str_getcsv(trim($headerLine));
                                    $validation = VendorSalesOrderDImporter::validateCsvHeaders($headers);
                                    
                                    if (!$validation['valid']) {
                                        $formatInfo = VendorSalesOrderDImporter::getFormatInfo();
                                        $errorDetails = implode("\n", $validation['errors']);
                                        
                                        Notification::make()
                                            ->title('⛔ Format Detail CSV Tidak Sesuai - Import Dibatalkan')
                                            ->body("**File:** Detail CSV\n\n**Error:** {$errorDetails}\n\n**Format yang diharapkan:** {$formatInfo['name']} v{$formatInfo['version']}\n**Terakhir diverifikasi:** {$formatInfo['last_verified']}\n\n⚠️ Hubungi developer jika format vendor berubah.")
                                            ->danger()
                                            ->persistent()
                                            ->send();
                                        
                                        return; // STOP - jangan lanjutkan import
                                    }
                                }
                            }
                            
                            // ✅ Format OK - Lanjutkan import
                            Notification::make()
                                ->title('✅ Format CSV Valid')
                                ->body('Header: 19 kolom OK | Detail: 13 kolom OK')
                                ->success()
                                ->duration(3000)
                                ->send();

                            if ($headerFile instanceof TemporaryUploadedFile) {
                                $headerPath = $headerFile->getRealPath();
                                if (!$headerFilename) {
                                    $headerFilename = $headerFile->getClientOriginalName();
                                }
                            } else {
                                $headerFile = is_array($headerFile) ? $headerFile[0] : $headerFile;
                                $headerPath = Storage::disk('local')->path($headerFile);
                                if (!$headerFilename) {
                                    // Karena sekarang file disimpan dengan nama asli, basename akan benar
                                    $headerFilename = basename($headerFile);
                                }
                            }

                            if ($detailFile instanceof TemporaryUploadedFile) {
                                $detailPath = $detailFile->getRealPath();
                                if (!$detailFilename) {
                                    $detailFilename = $detailFile->getClientOriginalName();
                                }
                            } else {
                                $detailFile = is_array($detailFile) ? $detailFile[0] : $detailFile;
                                $detailPath = Storage::disk('local')->path($detailFile);
                                if (!$detailFilename) {
                                    // Karena sekarang file disimpan dengan nama asli, basename akan benar
                                    $detailFilename = basename($detailFile);
                                }
                            }

                            if (!file_exists($headerPath)) {
                                throw new \Exception("Header file not found at: " . $headerPath);
                            }
                            if (!file_exists($detailPath)) {
                                throw new \Exception("Detail file not found at: " . $detailPath);
                            }

                            $areaCode = $data['rec_areacode'] ?? null;
                            $unitBisnis = $data['preferred_unit_bisnis'] ?? 'Heinz';

                            $headerResult = $importer->importHeaderCsv($headerPath, $areaCode, $unitBisnis, $headerFilename);
                            $detailResult = $importer->importDetailCsv($detailPath, $detailFilename);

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
                        $file = $data['file'] ?? null;
                        
                        if ($file && method_exists($file, 'getRealPath')) {
                            $filePath = $file->getRealPath();
                            
                            if (file_exists($filePath)) {
                                // Read first line (header)
                                $handle = fopen($filePath, 'r');
                                $headerLine = fgets($handle);
                                fclose($handle);
                                
                                if ($headerLine) {
                                    // 1. Check trailing commas
                                    $trimmed = rtrim($headerLine);
                                    $trailingCommas = strlen($headerLine) - strlen(rtrim($headerLine, ",\n\r"));
                                    
                                    if ($trailingCommas > 1) {
                                        Notification::make()
                                            ->title('❌ Format CSV Tidak Valid')
                                            ->body("File CSV memiliki {$trailingCommas} kolom kosong di akhir header. Maksimal 1 kolom kosong diperbolehkan.\n\nSolusi:\n1. Buka CSV di text editor (Notepad++)\n2. Hapus koma ekstra di akhir baris header\n3. Atau gunakan script clean-csv.php untuk membersihkan file")
                                            ->danger()
                                            ->persistent()
                                            ->duration(15000)
                                            ->send();
                                        
                                        $action->halt();
                                        return;
                                    }
                                    
                                    // 2. Validate header format against expected columns
                                    $headers = str_getcsv(trim($headerLine));
                                    $validation = VendorSalesOrderHImporter::validateCsvHeaders($headers);
                                    
                                    if (!$validation['valid']) {
                                        $formatInfo = VendorSalesOrderHImporter::getFormatInfo();
                                        $errorDetails = implode("\n", $validation['errors']);
                                        $expectedCols = implode(', ', array_slice($validation['expected_columns'], 0, 5)) . '...';
                                        $receivedCols = implode(', ', array_slice($validation['received_columns'], 0, 5)) . '...';
                                        
                                        Notification::make()
                                            ->title('⚠️ Format CSV Berubah - Import Dibatalkan')
                                            ->body("Format CSV tidak sesuai dengan format standar.\n\n**Error:** {$errorDetails}\n\n**Expected:** {$expectedCols}\n**Received:** {$receivedCols}\n\n**Format:** {$formatInfo['name']} v{$formatInfo['version']}\n**Last verified:** {$formatInfo['last_verified']}\n\nHubungi developer jika format vendor berubah.")
                                            ->danger()
                                            ->persistent()
                                            ->duration(20000)
                                            ->send();
                                        
                                        $action->halt();
                                        return;
                                    }
                                    
                                    // 3. Show warnings if any
                                    if (!empty($validation['warnings'])) {
                                        Notification::make()
                                            ->title('⚠️ Format Warning')
                                            ->body(implode("\n", $validation['warnings']))
                                            ->warning()
                                            ->duration(10000)
                                            ->send();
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
                    ->modalDescription('Proses ini akan mengecek: Toko valid, SO duplikat, SKU valid, Stock tersedia, Gantungan (AR), dan SKU deprecated.')
                    ->action(function () {
                        $userId = Auth::id();
                        
                        // Hanya ambil SO dengan invoice_status PENDING (belum di-generate)
                        $pending = VendorSalesOrderH::where('user_id', $userId)
                            ->where('invoice_status', 'PENDING')
                            ->get();

                        if ($pending->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada data untuk divalidasi')
                                ->warning()
                                ->send();
                            return;
                        }
                        
                        // Get gantungan retailer codes dari cache (diisi oleh scheduled job)
                        // DISABLED query langsung karena terlalu lambat (>30 detik)
                        $gantunganRetailers = Cache::get('gantungan_retailer_codes', []);

                        // Gunakan VendorSoValidationService untuk validasi lengkap
                        $service = new VendorSoValidationService();
                        
                        $errors = [
                            'retailer' => [],
                            'sku' => [],
                            'duplicate' => [],
                            'no_area' => [],
                            'stock' => [],
                            'gantungan' => [],
                            'deprecated' => [],
                            'below_minimum' => [],
                        ];
                        
                        $successCount = 0;
                        $totalCount = $pending->count();

                        foreach ($pending as $order) {
                            // Cek area dulu
                            if (empty($order->rec_areacode)) {
                                $errors['no_area'][] = $order->sales_order_number;
                            }
                            
                            // Jalankan validasi lengkap via service
                            $result = $service->validateSingle($order);
                            $order->refresh();
                            
                            // Collect errors - untuk notifikasi individual
                            if ($order->is_retailer_valid === false) {
                                $errors['retailer'][] = $order->retailer_code;
                            }
                            if ($order->is_duplicate) {
                                $errors['duplicate'][] = $order->sales_order_number;
                            }
                            if ($order->is_sku_valid === false) {
                                $errors['sku'][] = $order->sales_order_number;
                            }
                            if ($order->is_stock_sufficient === false) {
                                $errors['stock'][] = $order->sales_order_number;
                            }
                            // Cek gantungan berdasarkan retailer_code (sama dengan tab Aman Dikirim)
                            $hasGantungan = !empty($gantunganRetailers) && in_array($order->retailer_code, $gantunganRetailers);
                            if ($hasGantungan) {
                                $errors['gantungan'][] = $order->sales_order_number;
                            }
                            if ($order->has_deprecated_sku) {
                                $errors['deprecated'][] = $order->sales_order_number;
                            }
                            // Validasi minimum value 55rb
                            if ($order->net_value > 0 && $order->net_value < 55000) {
                                $errors['below_minimum'][] = $order->sales_order_number;
                            }
                            
                            // Hitung "OK" = AMAN DIKIRIM (sama dengan kriteria tab "Aman Dikirim")
                            // SO dianggap OK/aman HANYA jika:
                            // 1. Ada area
                            // 2. Retailer valid (not false)
                            // 3. SKU valid (not false)
                            // 4. Stock cukup (not false)
                            // 5. SO tidak duplikat (not true)
                            // 6. Net value >= 55.000
                            // 7. Tidak ada deprecated SKU (not true)
                            // 8. Tidak ada gantungan (cek dari $gantunganRetailers)
                            $isOk = !empty($order->rec_areacode)
                                && $order->is_retailer_valid !== false
                                && $order->is_sku_valid !== false
                                && $order->is_stock_sufficient !== false
                                && $order->is_duplicate !== true
                                && $order->net_value >= 55000
                                && $order->has_deprecated_sku !== true
                                && !$hasGantungan;
                            
                            if ($isOk) {
                                $successCount++;
                            }
                        }

                        // Show notifications
                        $hasErrors = false;
                        
                        if (!empty($errors['retailer'])) {
                            $hasErrors = true;
                            Notification::make()
                                ->title("❌ Toko Tidak Valid (" . count(array_unique($errors['retailer'])) . ")")
                                ->body(implode(', ', array_slice(array_unique($errors['retailer']), 0, 5)))
                                ->danger()->send();
                        }
                        if (!empty($errors['duplicate'])) {
                            $hasErrors = true;
                            Notification::make()
                                ->title("⚠️ SO Duplikat (" . count($errors['duplicate']) . ")")
                                ->body(implode(', ', array_slice($errors['duplicate'], 0, 5)))
                                ->warning()->send();
                        }
                        if (!empty($errors['sku'])) {
                            $hasErrors = true;
                            Notification::make()
                                ->title("❌ SKU Tidak Valid (" . count($errors['sku']) . " SO)")
                                ->danger()->send();
                        }
                        if (!empty($errors['stock'])) {
                            $hasErrors = true;
                            Notification::make()
                                ->title("⚠️ Stock Kurang (" . count($errors['stock']) . " SO)")
                                ->warning()->send();
                        }
                        if (!empty($errors['gantungan'])) {
                            Notification::make()
                                ->title("🔴 Ada Gantungan (" . count($errors['gantungan']) . " SO)")
                                ->danger()->send();
                        }
                        if (!empty($errors['deprecated'])) {
                            Notification::make()
                                ->title("🟠 SKU Deprecated (" . count($errors['deprecated']) . " SO)")
                                ->body('Ada SKU yang sudah tidak aktif. Klik tombol "Ganti SKU" untuk perbaiki.')
                                ->warning()->send();
                        }
                        if (!empty($errors['below_minimum'])) {
                            $hasErrors = true;
                            Notification::make()
                                ->title("❌ Nilai < 55rb (" . count($errors['below_minimum']) . " SO)")
                                ->body('SO dengan nilai total di bawah Rp 55.000 tidak dapat dikirim.')
                                ->danger()->send();
                        }
                        if (!empty($errors['no_area'])) {
                            Notification::make()
                                ->title("⚠️ Area Belum Diset (" . count($errors['no_area']) . " SO)")
                                ->body('Klik "Set Area" terlebih dahulu untuk validasi stock.')
                                ->warning()->send();
                        }
                        
                        // Summary notification - OK = sesuai kriteria tab "Aman Dikirim"
                        Notification::make()
                            ->title("Validasi Selesai: {$totalCount} SO")
                            ->body("✅ {$successCount} OK (Aman Dikirim) | ❌ " . ($totalCount - $successCount) . " Ada Masalah")
                            ->color($hasErrors ? 'warning' : 'success')
                            ->send();
                    }),

                // Action::make('generateInvoices')
                //     ->label('Generate & Kirim Invoice')
                //     ->icon('heroicon-o-document-plus')
                //     ->color('success')
                //     ->requiresConfirmation()
                //     ->modalDescription('Generate invoice untuk SO yang lolos validasi dan langsung kirim ke staging.')
                //     ->action(function () {
                //         $userId = Auth::id();
                //         $orders = VendorSalesOrderH::where('user_id', $userId)
                //             ->where('invoice_status', 'PENDING')
                //             ->whereNotNull('rec_areacode')
                //             ->get();

                //         if ($orders->isEmpty()) {
                //             Notification::make()
                //                 ->title('Tidak ada data untuk di-generate')
                //                 ->warning()->send();
                //             return;
                //         }

                //         $service = new InvoiceGeneratorService();
                //         $success = 0;
                //         $failed = 0;
                //         $errors = [];

                //         foreach ($orders as $order) {
                //             // Validasi dulu
                //             $validation = $service->validateBeforeGenerate($order);
                            
                //             if (!$validation['valid']) {
                //                 $failed++;
                //                 $errors[$order->sales_order_number] = $validation['errors'];
                //                 continue;
                //             }

                //             try {
                //                 $service->generateFromVendorSO($order);
                //                 $success++;
                //             } catch (\Throwable $e) {
                //                 $failed++;
                //                 $errors[$order->sales_order_number] = [$e->getMessage()];
                //             }
                //         }

                //         // Notification berdasarkan hasil
                //         if ($success > 0) {
                //             Notification::make()
                //                 ->title("✅ {$success} Invoice Berhasil Dikirim")
                //                 ->success()->send();
                //         }
                        
                //         if ($failed > 0) {
                //             $errorMsg = collect($errors)->map(fn($errs, $so) => "{$so}: " . implode(', ', $errs))->take(5)->implode("\n");
                //             Notification::make()
                //                 ->title("❌ {$failed} SO Gagal Generate")
                //                 ->body($errorMsg)
                //                 ->danger()
                //                 ->persistent()
                //                 ->send();
                //         }
                //     }),

                Action::make('generateReadyInvoices')
                    ->label('Generate Ready (Draft Siap Kirim)')
                    ->icon('heroicon-o-bolt')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalDescription('Generate invoice HANYA untuk SO yang AMAN DIKIRIM (lolos semua validasi blocking).')
                    ->action(function () {
                        $userId = Auth::id();
                        
                        // Get gantungan retailers untuk blocking
                        $gantunganRetailers = [];
                        try {
                            $gantunganRetailers = DB::connection('sqlsrv_tgu')
                                ->table('tgu_tr_invoice_h_import as h')
                                ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                                ->where('h.invoice_date', '>=', '2022-01-01')
                                ->whereNull('d.inv_invoice_number')
                                ->havingRaw('SUM(h.net_value) > 0')
                                ->groupBy('h.retailer_code')
                                ->pluck('h.retailer_code')
                                ->toArray();
                        } catch (\Throwable $e) {}
                        
                        // Filter SO yang AMAN - sama dengan tab "Aman Dikirim"
                        $orders = VendorSalesOrderH::where('user_id', $userId)
                            ->where('invoice_status', 'PENDING')
                            ->whereNotNull('rec_areacode')
                            ->whereNotNull('validated_at')
                            // Validasi tidak FALSE (bisa true atau null)
                            ->where(function ($sub) {
                                $sub->where('is_retailer_valid', '!=', false)
                                    ->orWhereNull('is_retailer_valid');
                            })
                            ->where(function ($sub) {
                                $sub->where('is_sku_valid', '!=', false)
                                    ->orWhereNull('is_sku_valid');
                            })
                            ->where(function ($sub) {
                                $sub->where('is_stock_sufficient', '!=', false)
                                    ->orWhereNull('is_stock_sufficient');
                            })
                            // Blocking: SO tidak duplikat
                            ->where(function ($sub) {
                                $sub->where('is_duplicate', false)
                                    ->orWhereNull('is_duplicate');
                            })
                            // Blocking: Net value >= 55.000
                            ->where('net_value', '>=', 55000)
                            ->get();

                            $ordersWithGantungan = $orders->filter(fn ($o) => 
                               in_array($o->retailer_code, $gantunganRetailers)
                            );

                            if ($ordersWithGantungan->isNotEmpty()) {
                                Notification::make()
                                    ->title("🔴 Ada {$ordersWithGantungan->count()} SO dengan Gantungan AR")
                                    ->warning()
                                    ->send();
                            }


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
                
                // Edit SKU action - hanya untuk deprecated/duplicate
                TableAction::make('editSkuAction')
                    ->label(fn ($record) => $record->replacement_sku ? 'Ganti SKU' : 'Edit SKU')
                    ->icon('heroicon-o-arrow-path')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('⚠️ Ganti SKU Deprecated')
                    ->modalDescription(function ($record) {
                        $oldSku = $record->stock_keeping_unit;
                        $newSku = $record->replacement_sku;
                        $message = $record->deprecated_sku_message ?? 'SKU sudah tidak aktif';
                        
                        // Jika belum ada di record, ambil dari master
                        if (!$newSku) {
                            $header = $record->header;
                            $business = $header?->preferred_unit_bisnis ?? 'Heinz';
                            $sku = strtolower(trim($oldSku));
                            
                            $replacement = \App\Models\SkuReplacement::active()
                                ->forBusiness($business)
                                ->whereRaw('LOWER(TRIM(old_sku)) = ?', [$sku])
                                ->whereNotNull('new_sku')
                                ->first();
                            
                            if ($replacement) {
                                $newSku = $replacement->new_sku;
                                $statusLabel = match($replacement->status) {
                                    'replaced' => 'digantikan',
                                    'discontinued' => 'dihentikan',
                                    default => 'tidak aktif'
                                };
                                $message = "SKU sudah {$statusLabel}";
                            }
                        }
                        
                        if ($newSku) {
                            return "SKU {$oldSku} akan diganti dengan SKU pengganti:\n\n✅ SKU Baru: {$newSku}\n\n{$message}";
                        }
                        return "SKU: {$oldSku}\n\n{$message}";
                    })
                    ->modalSubmitActionLabel('Ya, Ganti SKU')
                    ->action(function ($record) {
                        $oldSku = $record->stock_keeping_unit;
                        $newSku = $record->replacement_sku;
                        
                        // Jika replacement_sku belum ada, ambil dari master
                        if (!$newSku) {
                            $header = $record->header;
                            $business = $header?->preferred_unit_bisnis ?? 'Heinz';
                            $sku = strtolower(trim($oldSku));
                            
                            $replacement = \App\Models\SkuReplacement::active()
                                ->forBusiness($business)
                                ->whereRaw('LOWER(TRIM(old_sku)) = ?', [$sku])
                                ->whereNotNull('new_sku')
                                ->first();
                            
                            if ($replacement) {
                                $newSku = $replacement->new_sku;
                            }
                        }
                        
                        if (!$newSku) {
                            Notification::make()
                                ->title('Tidak ada SKU pengganti')
                                ->body('SKU ini tidak memiliki SKU pengganti di master')
                                ->warning()
                                ->send();
                            return;
                        }
                        
                        // Get product name for new SKU from master
                        $header = $record->header;
                        $preferredBusiness = $header?->preferred_unit_bisnis ?? 'Heinz';
                        $newProductName = null;
                        
                        try {
                            $product = \App\Models\SqlServer\ProductBusiness::where('SKU_Business', $newSku)
                                ->where('Business', $preferredBusiness)
                                ->first();
                            $newProductName = $product?->SKU_description;
                        } catch (\Throwable $e) {
                            // Ignore
                        }
                        
                        // Update SKU and clear flags + save change note
                        $changeNote = "SKU diubah dari {$oldSku} ke {$newSku}";
                        if ($newProductName) {
                            $changeNote .= " ({$newProductName})";
                        }
                        $changeNote .= " - Alasan: SKU deprecated/tidak aktif";
                        
                        $updateData = [
                            'stock_keeping_unit' => $newSku,
                            'original_sku' => $record->original_sku ?? $oldSku, // Simpan SKU asli pertama kali
                            'sku_change_note' => $changeNote,
                            'sku_changed_at' => now(),
                            'sku_changed_by' => Auth::id(),
                            'is_deprecated_sku' => false,
                            'replacement_sku' => null,
                            'deprecated_sku_message' => null,
                            'is_duplicate_sku_by_name' => false,
                            'suggested_correct_sku' => null,
                        ];
                        
                        if ($newProductName) {
                            $updateData['product_name_from_master'] = $newProductName;
                        }
                        
                        $record->update($updateData);
                        
                        // Re-validate
                        if ($header && $header->rec_areacode) {
                            $service = new VendorSoValidationService();
                            $service->validateSingle($header);
                        }
                        
                        Notification::make()
                            ->title('✅ SKU Berhasil Diganti')
                            ->body("SKU: {$oldSku} → {$newSku}" . ($newProductName ? "\nProduk: {$newProductName}" : ''))
                            ->success()
                            ->duration(5000)
                            ->send();
                        
                        Log::info("Auto SKU replacement", [
                            'detail_id' => $record->id,
                            'old_sku' => $oldSku,
                            'new_sku' => $newSku,
                            'product' => $newProductName,
                            'user_id' => Auth::id(),
                        ]);
                    })
                    ->visible(function ($record) {
                        // Show jika ada flag deprecated
                        if ($record->is_deprecated_sku) {
                            return true;
                        }
                        
                        // Real-time check: cek langsung ke master sku_replacements (dengan atau tanpa new_sku)
                        $header = $record->header;
                        $business = $header?->preferred_unit_bisnis ?? 'Heinz';
                        $sku = strtolower(trim($record->stock_keeping_unit ?? ''));
                        
                        if (empty($sku)) {
                            return false;
                        }
                        
                        // Cache untuk performa - show action jika SKU ada di sku_replacements
                        $cacheKey = "deprecated_sku_action_{$sku}_{$business}";
                        return Cache::remember($cacheKey, 60, function () use ($sku, $business) {
                            return \App\Models\SkuReplacement::active()
                                ->forBusiness($business)
                                ->whereRaw('LOWER(TRIM(old_sku)) = ?', [$sku])
                                ->exists();
                        });
                    }),
                
                // Individual action untuk reject SKU
                TableAction::make('rejectSku')
                    ->label('Reject SKU')
                    ->icon('heroicon-o-x-circle')
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalHeading('Reject SKU Bermasalah?')
                    ->modalDescription(fn ($record) => "SKU: {$record->stock_keeping_unit}\nProduk: " . ($record->product_name_from_master ?: '-') . "\n\nSKU akan dipindahkan ke tabel rejected untuk evaluasi.")
                    ->form([
                        \Filament\Forms\Components\Select::make('rejection_type')
                            ->label('Tipe Rejection')
                            ->options([
                                'invalid_sku' => 'SKU Tidak Valid (tidak ada di master)',
                                'stock_empty' => 'Stock Kosong',
                                'duplicate_sku' => 'SKU Duplicate (produk sama)',
                                'deprecated_sku' => 'SKU Deprecated (sudah tidak aktif)',
                                'user_manual' => 'Manual (alasan lain)',
                            ])
                            ->default(function ($record) {
                                if ($record->is_sku_valid === false) return 'invalid_sku';
                                if ($record->is_stock_available === false) return 'stock_empty';
                                if ($record->is_deprecated_sku) return 'deprecated_sku';
                                if ($record->is_duplicate_sku_by_name) return 'duplicate_sku';
                                return 'user_manual';
                            })
                            ->required(),
                        \Filament\Forms\Components\Textarea::make('rejection_reason')
                            ->label('Alasan Rejection')
                            ->placeholder('Opsional: Tambahkan catatan kenapa SKU ditolak')
                            ->rows(3),
                    ])
                    ->action(function ($record, array $data) {
                        try {
                            $service = new VendorSkuRejectionService();
                            $rejected = $service->rejectSku(
                                $record,
                                $data['rejection_type'],
                                $data['rejection_reason'] ?? null
                            );
                            
                            Notification::make()
                                ->title('SKU Berhasil Di-reject')
                                ->body("SKU {$record->stock_keeping_unit} dipindahkan ke tabel rejected")
                                ->success()
                                ->send();
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal Reject SKU')
                                ->body($e->getMessage())
                                ->danger()
                                ->send();
                        }
                    })
                    ->visible(fn ($record) => 
                        $record->is_sku_valid === false || 
                        $record->is_stock_available === false || 
                        $record->is_duplicate_sku_by_name ||
                        $record->is_deprecated_sku
                    ),
            ])
            ->bulkActions([
                BulkActionGroup::make([
                    // BulkAction::make('generateInvoicesSelected')
                    //     ->label('Generate & Kirim Invoice')
                    //     ->icon('heroicon-o-document-plus')
                    //     ->color('success')
                    //     ->requiresConfirmation()
                    //     ->modalDescription('Generate invoice untuk SO yang dipilih dan langsung kirim ke staging.')
                    //     ->action(function (Collection $records) {
                    //         // Get unique header IDs from selected detail records
                    //         $headerIds = $records->pluck('vendor_sales_order_h_id')->unique();
                            
                    //         $orders = VendorSalesOrderH::whereIn('id', $headerIds)
                    //             ->where('invoice_status', 'PENDING')
                    //             ->whereNotNull('rec_areacode')
                    //             ->get();

                    //         if ($orders->isEmpty()) {
                    //             Notification::make()
                    //                 ->title('Tidak ada SO yang valid untuk di-generate')
                    //                 ->body('Pastikan SO memiliki area dan belum pernah di-generate.')
                    //                 ->warning()->send();
                    //             return;
                    //         }

                    //         $service = new InvoiceGeneratorService();
                    //         $success = 0;
                    //         $failed = 0;
                    //         $errors = [];

                    //         foreach ($orders as $order) {
                    //             // Validasi dulu
                    //             $validation = $service->validateBeforeGenerate($order);
                                
                    //             if (!$validation['valid']) {
                    //                 $failed++;
                    //                 $errors[$order->sales_order_number] = $validation['errors'];
                    //                 continue;
                    //             }

                    //             try {
                    //                 $service->generateFromVendorSO($order);
                    //                 $success++;
                    //             } catch (\Throwable $e) {
                    //                 $failed++;
                    //                 $errors[$order->sales_order_number] = [$e->getMessage()];
                    //             }
                    //         }

                    //         // Notification berdasarkan hasil
                    //         if ($success > 0) {
                    //             Notification::make()
                    //                 ->title("✅ {$success} Invoice Berhasil Dikirim")
                    //                 ->success()->send();
                    //         }
                            
                    //         if ($failed > 0) {
                    //             $errorMsg = collect($errors)->map(fn($errs, $so) => "{$so}: " . implode(', ', $errs))->take(5)->implode("\n");
                    //             Notification::make()
                    //                 ->title("❌ {$failed} SO Gagal Generate")
                    //                 ->body($errorMsg)
                    //                 ->danger()
                    //                 ->persistent()
                    //                 ->send();
                    //         }
                    //     })
                    //     ->deselectRecordsAfterCompletion(),

                    BulkAction::make('generateReadySelected')
                        ->label('Generate Ready (Draft Siap Kirim)')
                        ->icon('heroicon-o-bolt')
                        ->color('warning')
                        ->requiresConfirmation()
                        ->modalDescription('Generate invoice HANYA untuk SO terpilih yang AMAN DIKIRIM (lolos semua validasi blocking).')
                        ->action(function (Collection $records) {
                            $headerIds = $records->pluck('vendor_sales_order_h_id')->unique();
                            
                            // Get gantungan retailers untuk blocking
                            $gantunganRetailers = [];
                            try {
                                $gantunganRetailers = DB::connection('sqlsrv_tgu')
                                    ->table('tgu_tr_invoice_h_import as h')
                                    ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                                    ->where('h.invoice_date', '>=', '2022-01-01')
                                    ->whereNull('d.inv_invoice_number')
                                    ->havingRaw('SUM(h.net_value) > 0')
                                    ->groupBy('h.retailer_code')
                                    ->pluck('h.retailer_code')
                                    ->toArray();
                            } catch (\Throwable $e) {}

                            // Filter SO yang AMAN dari yang dipilih - sama dengan tab "Aman Dikirim"
                            $orders = VendorSalesOrderH::whereIn('id', $headerIds)
                                ->where('invoice_status', 'PENDING')
                                ->whereNotNull('rec_areacode')
                                ->whereNotNull('validated_at')
                                // Validasi tidak FALSE (bisa true atau null)
                                ->where(function ($sub) {
                                    $sub->where('is_retailer_valid', '!=', false)
                                        ->orWhereNull('is_retailer_valid');
                                })
                                ->where(function ($sub) {
                                    $sub->where('is_sku_valid', '!=', false)
                                        ->orWhereNull('is_sku_valid');
                                })
                                ->where(function ($sub) {
                                    $sub->where('is_stock_sufficient', '!=', false)
                                        ->orWhereNull('is_stock_sufficient');
                                })
                                // Blocking: SO tidak duplikat
                                ->where(function ($sub) {
                                    $sub->where('is_duplicate', false)
                                        ->orWhereNull('is_duplicate');
                                })
                                // Blocking: Net value >= 55.000
                                ->where('net_value', '>=', 55000)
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
                    
                    // Bulk action untuk reject SKU bermasalah (gabungan)
                    BulkAction::make('rejectBermasalahSkus')
                        ->label('Reject SKU Bermasalah')
                        ->icon('heroicon-o-x-circle')
                        ->color('danger')
                        ->requiresConfirmation()
                        ->modalHeading('Reject SKU Bermasalah?')
                        ->modalDescription(function (Collection $records) {
                            $count = $records->count();
                            return "Akan memindahkan {$count} SKU yang dipilih ke tabel rejected untuk evaluasi.\n\nPilih tipe rejection yang sesuai.";
                        })
                        ->form([
                            \Filament\Forms\Components\Select::make('rejection_type')
                                ->label('Tipe Rejection')
                                ->options([
                                    'invalid_sku' => 'SKU Tidak Valid (tidak ada di master)',
                                    'stock_empty' => 'Stock Kosong',
                                    'duplicate_sku' => 'SKU Duplicate (produk sama)',
                                    'deprecated_sku' => 'SKU Deprecated (sudah tidak aktif)',
                                    'user_manual' => 'Manual (alasan lain)',
                                ])
                                ->default('invalid_sku')
                                ->required()
                                ->native(false)
                                ->helperText('Pilih tipe rejection yang sesuai untuk SKU yang dipilih'),
                            
                            \Filament\Forms\Components\Textarea::make('rejection_reason')
                                ->label('Alasan Rejection (Opsional)')
                                ->placeholder('Tambahkan catatan kenapa SKU ditolak...')
                                ->rows(3)
                                ->helperText('Alasan ini akan disimpan untuk semua SKU yang di-reject'),
                        ])
                        ->action(function (Collection $records, array $data) {
                            $service = new VendorSkuRejectionService();
                            $rejectionType = $data['rejection_type'];
                            $customReason = $data['rejection_reason'] ?? null;
                            $ids = $records->pluck('id')->toArray();
                            
                            try {
                                $result = $service->bulkRejectSkus($ids, $rejectionType, $customReason);
                                
                                Notification::make()
                                    ->title("✅ {$result['success']} SKU Berhasil Di-reject")
                                    ->body("SKU dipindahkan ke tabel rejected dengan tipe: {$rejectionType}" . ($result['failed'] > 0 ? "\n\n{$result['failed']} SKU gagal di-reject" : ''))
                                    ->success()
                                    ->send();
                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title('❌ Gagal Reject SKU')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                            }
                        })
                        ->deselectRecordsAfterCompletion(),
                    
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
