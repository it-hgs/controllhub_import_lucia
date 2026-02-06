<?php

namespace App\Filament\Resources\SoHeads\Tables;

use App\Filament\Imports\SoHeadImporter;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Tables\Actions\BulkAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ImportAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\SelectColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Grouping\Group;
use Filament\Tables\Table;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use App\Services\SoInvoiceService;
use App\Models\SqlServer\OrdertakeSalesH;


class SoHeadsTable
{
    /**
     * Get list of SO numbers that already exist in RCM
     * 
     * @return array
     */
    public static function getExistingSoNumbersInRcm(): array
    {
        return Cache::remember('so_numbers_in_rcm_v1', 300, function () {
            try {
                return OrdertakeSalesH::where('rec_status', '1')
                    ->pluck('so_number')
                    ->filter()
                    ->toArray();
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('getExistingSoNumbersInRcm failed: ' . $e->getMessage());
                return [];
            }
        });
    }

    /**
     * Check if SO number already exists in RCM
     * 
     * @param string $soNumber
     * @return bool
     */
    public static function isSoNumberInRcm(string $soNumber): bool
    {
        $existingSoNumbers = self::getExistingSoNumbersInRcm();
        return in_array($soNumber, $existingSoNumbers);
    }

    /**
     * Check if retailer has outstanding debt (gantungan)
     * LOGIC: Invoice ada di tgu_tr_invoice_h_import tapi TIDAK ada di TGU_tr_invoice_d_driver
     * Filter: Hanya invoice >= 2022-01-01
     * 
     * @param string $retailerCode
     * @param string|null $branchCode Optional branch code to filter by
     * @return float
     */
    public static function getRetailerOutstanding(string $retailerCode, ?string $branchCode = null): float
    {
        try {
            // Query invoice dari h_import yang tidak ada di driver (gantungan)
            $query = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_h_import as h')
                ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                ->where('h.retailer_code', $retailerCode)
                ->where('h.invoice_date', '>=', '2022-01-01')
                ->whereNull('d.inv_invoice_number'); // Tidak ada di driver = GANTUNGAN
            
            // Filter berdasarkan branch jika parameter ada
            if ($branchCode) {
                $query->where('h.branch_code', $branchCode);
            }
            
            $gantunganInvoices = $query->select(['h.invoice_number', 'h.net_value'])->get();

            $total = $gantunganInvoices->sum('net_value');
            return (float) $total;
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('getRetailerOutstanding failed: ' . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Check if retailer has gantungan (outstanding > 0)
     * 
     * @param string $retailerCode
     * @param string|null $branchCode Optional branch code to filter by
     * @return bool
     */
    public static function hasGantungan(string $retailerCode, ?string $branchCode = null): bool
    {
        return self::getRetailerOutstanding($retailerCode, $branchCode) > 0;
    }

    /**
     * Get invoice history with gantungan/lunas status
     * Returns invoices sorted: gantungan on top, lunas below
     * 
     * @return array ['gantungan' => [...], 'lunas' => [...], 'total_gantungan' => float]
     */
    public static function getRetailerInvoiceHistory(string $retailerCode): array
    {
        $retailerCode = trim($retailerCode); // Fix whitespace issues
        try {
            // Ambil 200 invoice terakhir (Paid & Unpaid) untuk history lengkap
            $invoices = DB::connection('sqlsrv_tgu')
                ->table('tgu_tr_invoice_d')
                ->where('inv_retailer_code', 'like', $retailerCode . '%') // Use LIKE for robust matching (handles padding)
                // Hapus filter > 0 agar yang lunas juga muncul sebagai history
                // ->whereRaw('(inv_value - ISNULL(inv_valuepay, 0)) > 0') 
                ->select(['inv_code', 'inv_value', 'inv_valuepay', 'inv_invoice_date'])
                ->orderBy('inv_invoice_date', 'desc')
                ->limit(1000) 
                ->get();

            $gantungan = [];
            $lunas = [];     // Lunas di Driver (tapi sistem belum)
            $paid = [];      // Lunas di Sistem (Saldo 0)
            
            $totalGantungan = 0;
            $jumlahGantungan = 0;

            // Optimasi: Bulk check ke driver table
            $invCodes = $invoices->pluck('inv_code')->toArray();
            
            $driverMap = [];
            if (!empty($invCodes)) {
                $driverRecords = DB::connection('sqlsrv_tgu')
                    ->table('TGU_tr_invoice_d_driver')
                    ->where(function($q) use ($invCodes) {
                        $q->whereIn('inv_code', $invCodes)
                          ->orWhereIn('inv_remarks', $invCodes);
                    })
                    ->select(['inv_code', 'inv_remarks', 'rec_datecreate']) // Removed 'id' - column doesn't exist
                    ->get();
                
                foreach ($driverRecords as $dr) {
                    if ($dr->inv_code && in_array($dr->inv_code, $invCodes)) {
                        $driverMap[$dr->inv_code] = $dr;
                    }
                    if ($dr->inv_remarks && in_array($dr->inv_remarks, $invCodes)) {
                        $driverMap[$dr->inv_remarks] = $dr;
                    }
                }
            }
            
            // Get Invoice Product Details
            $detailsMap = [];
            if (!empty($invCodes)) {
                try {
                    $details = DB::connection('sqlsrv_tgu')
                        ->table('tgu_tr_invoice_d_product')
                        ->whereIn('inv_code', $invCodes)
                        ->select([
                            'inv_code', 
                            'inv_distributor_stock_keeping_unit as sku', 
                            'inv_unit_quantity as qty_unit', 
                            'inv_eaches_quantity as qty_pcs', 
                            'inv_net_value as amount'
                        ])
                        ->get();
                        
                    foreach ($details as $d) {
                        $detailsMap[$d->inv_code][] = $d;
                    }
                } catch (\Throwable $e) { 
                    \Illuminate\Support\Facades\Log::warning('Invoice detail fetch failed: ' . $e->getMessage());
                }
            }

            foreach ($invoices as $inv) {
                $saldo = ($inv->inv_value ?? 0) - ($inv->inv_valuepay ?? 0);
                
                $driverRecord = $driverMap[$inv->inv_code] ?? null;
                $details = $detailsMap[$inv->inv_code] ?? [];
                
                $invoiceData = [
                    'inv_code' => $inv->inv_code,
                    'inv_value' => $inv->inv_value,
                    'inv_valuepay' => $inv->inv_valuepay,
                    'saldo' => $saldo,
                    'inv_date' => $inv->inv_invoice_date, // Map correctly
                    'details' => $details,
                ];
                
                if ($saldo <= 100) { // Toleransi koma/low value dianggap lunas sistem
                     $invoiceData['status'] = 'paid';
                     $paid[] = $invoiceData;
                } elseif ($driverRecord) {
                    // Saldo > 0 TAPI ada di driver table = LUNAS DRIVER
                    $invoiceData['driver_inv_code'] = $driverRecord->inv_code ?? null;
                    $invoiceData['driver_date'] = $driverRecord->rec_datecreate ?? null;
                    $invoiceData['status'] = 'lunas_driver';
                    $lunas[] = $invoiceData;
                } else {
                    // Saldo > 0 DAN tidak ada di driver = GANTUNGAN MURNI
                    $invoiceData['status'] = 'gantungan';
                    $gantungan[] = $invoiceData;
                    // Hanya ini yang dihitung sebagai AR
                    $totalGantungan += $saldo;
                    $jumlahGantungan++; 
                }
            }

            return [
                'gantungan' => $gantungan,
                'lunas' => $lunas, // Lunas Driver
                'paid' => $paid,   // Lunas Sistem
                // Return metric yang konsisten untuk Tabel AR
                'total_gantungan' => $totalGantungan,
                'jumlah_gantungan' => $jumlahGantungan,
            ];
        } catch (\Throwable $e) {
            \Illuminate\Support\Facades\Log::error('getRetailerInvoiceHistory FAILED for ' . $retailerCode . ': ' . $e->getMessage());
            return [
                'gantungan' => [], 'lunas' => [], 'paid' => [],
                'total_gantungan' => 0, 'jumlah_gantungan' => 0
            ];
        }
    }


    /**
     * Cache TTL for SQL Server data (in seconds)
     * Short TTL to balance freshness vs performance
     */
    protected const CACHE_TTL = 60; // 1 minute

    /**
     * Get AR data with caching
     * Menggunakan logika yang sama dengan infolist: h_import yang tidak ada di driver
     * 
     * @param string $retailerCode
     * @param string|null $branchCode Optional branch code to filter by
     * @return array
     */
    public static function getCachedArData(string $retailerCode, ?string $branchCode = null): array
    {
        // Cache key berbeda untuk setiap branch
        $cacheKey = "so_ar_data_{$retailerCode}" . ($branchCode ? "_{$branchCode}" : '');
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($retailerCode, $branchCode) {
            try {
                // Query invoice dari h_import yang tidak ada di driver (gantungan)
                // SAMA dengan logic di SoHeadInfolist::getGantunganTidakDiDriver
                $query = DB::connection('sqlsrv_tgu')
                    ->table('tgu_tr_invoice_h_import as h')
                    ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                    ->where('h.retailer_code', $retailerCode)
                    ->where('h.invoice_date', '>=', '2022-01-01')
                    ->whereNull('d.inv_invoice_number'); // Tidak ada di driver = GANTUNGAN
                
                // Filter berdasarkan branch jika parameter ada
                if ($branchCode) {
                    $query->where('h.branch_code', $branchCode);
                }
                
                $gantunganInvoices = $query->select(['h.invoice_number', 'h.net_value'])->get();

                $total = $gantunganInvoices->sum('net_value');
                $jumlah = $gantunganInvoices->count();
                
                return [
                    'hutang' => (float) $total,
                    'jumlah_invoice' => $jumlah
                ];
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('getCachedArData failed: ' . $e->getMessage());
                return [
                    'hutang' => 0,
                    'jumlah_invoice' => 0
                ];
            }
        });
    }

    /**
     * Get retailer store type with caching
     */
    public static function getStoreType(string $retailerCode): ?string
    {
        $cacheKey = "so_store_type_{$retailerCode}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($retailerCode) {
            try {
                $retailer = DB::connection('sqlsrv_tgu')
                    ->table('tgu_ms_retailer')
                    ->where('code', $retailerCode)
                    ->select('sales_attribute')
                    ->first();
                
                return $retailer->sales_attribute ?? null;
            } catch (\Throwable $e) {
                return null;
            }
        });
    }

    /**
     * Get credit limit data (real-time, no caching)
     */
    public static function getCachedCreditLimitData(string $retailerCode): array
    {
        try {
            $retailer = DB::connection('sqlsrv_tgu')
                ->table('tgu_ms_retailer')
                ->where('code', $retailerCode)
                ->select([
                    DB::raw('CAST(ISNULL(credit_limit, 0) AS DECIMAL(18,2)) as credit_limit'),
                ])
                ->first();
            
            return [
                'credit_limit' => (float) ($retailer->credit_limit ?? 0),
                'to_be_credit_checked' => true, // Default true untuk tgu_ms_retailer
                'credit_terms' => '',
            ];
        } catch (\Throwable $e) {
            return [
                'credit_limit' => 0,
                'to_be_credit_checked' => false,
                'credit_terms' => '',
            ];
        }
    }

    /**
     * Get credit limit data (alias for validation)
     */
    public static function getCreditLimitData(string $retailerCode): array
    {
        return self::getCachedCreditLimitData($retailerCode);
    }

    /**
     * Get cached retailer data (using new cache method)
     */
    public static function getCachedRetailerData(string $retailerCode): ?array
    {
        $salesAttribute = self::getStoreType($retailerCode);
        if ($salesAttribute === null) {
            return null;
        }
        return ['sales_attribute' => $salesAttribute];
    }

    /**
     * Validate credit limit before sending SO to RCM
     * Returns: ['valid' => bool, 'error' => string|null, 'remaining' => float]
     */
    public static function validateCreditLimit(string $retailerCode, float $newOrderValue): array
    {
        // 1. Get store type
        $storeType = self::getStoreType($retailerCode);
        
        // 2. Skip validation for Cash stores
        if (strtolower($storeType ?? '') === 'cash') {
            return [
                'valid' => true,
                'error' => null,
                'remaining' => null,
                'store_type' => 'Cash',
                'skip_reason' => 'Cash store - no credit check needed',
            ];
        }
        
        // 3. Get credit limit data
        $creditData = self::getCreditLimitData($retailerCode);
        $creditLimit = $creditData['credit_limit'];
        $toBeCreditChecked = $creditData['to_be_credit_checked'];
        
        // 4. Skip if no credit limit defined or credit check not required
        if ($creditLimit <= 0 || !$toBeCreditChecked) {
            return [
                'valid' => true,
                'error' => null,
                'remaining' => null,
                'store_type' => 'Credit',
                'skip_reason' => 'No credit limit defined or credit check disabled',
            ];
        }
        
        // 5. Get current outstanding (uses Cache::remember internally)
        $arData = self::getCachedArData($retailerCode);
        $outstanding = $arData['hutang'] ?? 0;
        
        // 6. Calculate remaining credit
        $remainingCredit = $creditLimit - $outstanding - $newOrderValue;
        
        // 7. Check if over limit
        if ($remainingCredit < 0) {
            return [
                'valid' => false,
                'error' => "Credit limit exceeded. Limit: Rp " . number_format($creditLimit, 0, ',', '.') . 
                          ", Outstanding: Rp " . number_format($outstanding, 0, ',', '.') . 
                          ", Order: Rp " . number_format($newOrderValue, 0, ',', '.') . 
                          ", Over by: Rp " . number_format(abs($remainingCredit), 0, ',', '.'),
                'remaining' => $remainingCredit,
                'credit_limit' => $creditLimit,
                'outstanding' => $outstanding,
                'store_type' => 'Credit',
            ];
        }
        
        return [
            'valid' => true,
            'error' => null,
            'remaining' => $remainingCredit,
            'credit_limit' => $creditLimit,
            'outstanding' => $outstanding,
            'store_type' => 'Credit',
        ];
    }

    public static function configure(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(function (\Illuminate\Database\Eloquent\Builder $query) {
                // Hide sent records from table (only show pending and failed)
                $query->where(function ($q) {
                    $q->whereNull('upload_status')
                      ->orWhereNotIn('upload_status', ['sent', 'sent_to_invoice']);
                });
                
                // Hide products with so_status = 'Rejected'
                $query->where(function ($q) {
                    $q->whereNull('so_status')
                      ->orWhere('so_status', '!=', 'Rejected');
                });
                
                // Priority sorting:
                // 1. Special retailer (is_special_retailer = 1) at TOP
                // 2. Then sort by so_number to keep same SO together
                // 3. Invalid records (validation failed) within each SO
                $query->orderByRaw("CASE WHEN is_special_retailer = 1 THEN 0 ELSE 1 END")
                      ->orderBy('so_number')
                      ->orderByRaw("CASE WHEN is_retailer_valid = 0 OR is_business_name_valid = 0 OR is_sku_valid = 0 THEN 0 ELSE 1 END");
                
                // NOTE: Removed pre-loading here because it runs on EVERY query change
                // (pagination, search, filter) which causes heavy SQL Server queries.
                // Data is now loaded lazily with caching in getStateUsing callbacks.
            })
            ->poll('5s') // DISABLED: Causes heavy reload every 5s
            ->defaultPaginationPageOption(25)
            ->paginated([10, 25, 50, 100])
            ->groups([
                Group::make('so_number')
                    ->label('SO Number')
                    ->collapsible()
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(function ($record) {
                        $special = $record->is_special_retailer ? '⭐ ' : '';
                        
                        // Get all items for this SO to calculate totals
                        $soItems = \App\Models\SoHead::where('so_number', $record->so_number)
                            ->where('user_id', $record->user_id)
                            ->get();
                        
                        $totalSku = $soItems->count();
                        $totalAmount = $soItems->sum('order_amt'); // Sudah harga fix dari SO
                        
                        // Get credit limit from retailer_company_principal (same source as column)
                        $creditData = self::getCachedCreditLimitData($record->retailer_code);
                        $creditLimit = (float) ($creditData['credit_limit'] ?? 0);
                        
                        // Check stock issues
                        $stockIssues = [];
                        $hasInsufficientStock = false;
                        $hasZeroValueSku = false;
                        
                        foreach ($soItems as $item) {
                            // Check if SKU value is 0
                            if (empty($item->order_amt) || $item->order_amt <= 0) {
                                $hasZeroValueSku = true;
                                $stockIssues[] = "SKU {$item->sku}: Nilai 0";
                            }
                            
                            // Check stock availability (if order_qty_pcs exists)
                            if (isset($item->order_qty_pcs) && $item->order_qty_pcs > 0) {
                                // Get available stock from warehouse
                                try {
                                    $areaCode = $item->rec_areacode;
                                    if ($areaCode) {
                                        $stock = \App\Models\SqlServer\StockGudang::where('sku', $item->sku)
                                            ->where('area_code', $areaCode)
                                            ->value('available_stock');
                                        
                                        if ($stock !== null && $item->order_qty_pcs > $stock) {
                                            $hasInsufficientStock = true;
                                            $stockIssues[] = "SKU {$item->sku}: Minta {$item->order_qty_pcs}, Tersedia {$stock}";
                                        }
                                    }
                                } catch (\Throwable $e) {
                                    // Ignore stock check errors
                                }
                            }
                        }
                        
                        // Determine status
                        $percentage = $creditLimit > 0 ? ($totalAmount / $creditLimit) * 100 : 0;
                        
                        // Priority: Stock issues > Credit limit issues
                        if ($hasInsufficientStock) {
                            $status = "🚫 Stock Tidak Cukup";
                            $statusColor = "text-red-700 font-bold";
                        } elseif ($hasZeroValueSku) {
                            $status = "⚠️ Ada SKU Nilai 0";
                            $statusColor = "text-orange-600 font-bold";
                        } elseif ($totalAmount > $creditLimit && $creditLimit > 0) {
                            $status = "⚠️ Order Melebihi Limit";
                            $statusColor = "text-red-600 font-bold";
                        } elseif ($percentage >= 80 && $creditLimit > 0) {
                            $status = "⚡ Mendekati Limit";
                            $statusColor = "text-orange-500 font-semibold";
                        } else {
                            $status = "✅ Order Aman";
                            $statusColor = "text-green-600";
                        }
                        
                        $creditLimitFormatted = number_format($creditLimit, 0, ',', '.');
                        $totalAmountFormatted = number_format($totalAmount, 0, ',', '.');
                        
                        $html = "<div class='space-y-1'>";
                        $html .= "<div class='font-bold text-base'>{$special}SO: {$record->so_number} | {$record->retailer_code} - {$record->business_name}</div>";
                        $html .= "<div class='text-sm text-gray-600 dark:text-gray-400'>";
                        $html .= "Limit: <span class='font-semibold'>Rp {$creditLimitFormatted}</span> • ";
                        $html .= "Total SKU: <span class='font-semibold'>{$totalSku}</span> • ";
                        $html .= "Total Amount: <span class='font-semibold'>Rp {$totalAmountFormatted}</span>";
                        $html .= "</div>";
                        $html .= "<div class='text-sm {$statusColor}'>{$status}</div>";
                        
                        // Show stock issues details if any
                        if (!empty($stockIssues) && count($stockIssues) <= 3) {
                            $html .= "<div class='text-xs text-red-600 dark:text-red-400 mt-1'>";
                            foreach ($stockIssues as $issue) {
                                $html .= "<div>• {$issue}</div>";
                            }
                            $html .= "</div>";
                        } elseif (count($stockIssues) > 3) {
                            $html .= "<div class='text-xs text-red-600 dark:text-red-400 mt-1'>";
                            $html .= "• " . count($stockIssues) . " SKU bermasalah";
                            $html .= "</div>";
                        }
                        
                        $html .= "</div>";
                        
                        return new \Illuminate\Support\HtmlString($html);
                    })
                    ->getDescriptionFromRecordUsing(function ($record) {
                        return "Tanggal: " . ($record->so_date ? $record->so_date->format('d/m/Y') : '-');
                    }),
                    
                Group::make('retailer_code')
                    ->label('Retailer')
                    ->collapsible()
                    ->titlePrefixedWithLabel(false)
                    ->getTitleFromRecordUsing(function ($record) {
                        $special = $record->is_special_retailer ? '⭐ ' : '';
                        return "{$special}{$record->retailer_code} - {$record->business_name}";
                    }),
            ])
            ->defaultGroup('so_number')
            ->collapsedGroupsByDefault()
            ->groupingSettingsInDropdownOnDesktop()
            ->columns([
                TextColumn::make('so_date')
                    ->label('SO Date')
                    ->date('d/m/Y')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('so_number')
                    ->label('SO Number')
                    ->sortable()
                    ->searchable()
                    ->copyable(),

                TextColumn::make('retailer_code')
                    ->toggleable()
                    ->searchable()
                    ->copyable()
                    ->color(function ($state, $record) {
                        if (empty($state))
                            return null;

                        // Gunakan nilai cached dari database (diset saat import)
                        if ($record->is_retailer_valid === false || $record->is_retailer_valid === 0) {
                            return 'danger';
                        }

                        return null; // Valid atau belum dicek = no color
                    })
                    ->tooltip(function ($state, $record) {
                        if (empty($state))
                            return null;

                        if ($record->is_retailer_valid === false || $record->is_retailer_valid === 0) {
                            return 'Toko tidak ditemukan di RCM';
                        }

                        return null;
                    }),


                TextColumn::make('business_name')
                    ->label('Business Name')
                    ->limit(30)
                    ->tooltip(function ($state, $record) {
                        if (empty($state))
                            return null;
                        if ($record->is_business_name_valid === false) {
                            return 'Business Name berbeda dengan RCM';
                        }
                        return $state;
                    })
                    ->color(function ($state, $record) {
                        if (empty($state))
                            return null;
                        // Kuning: kode ada tapi nama berbeda
                        if ($record->is_business_name_valid === false || $record->is_business_name_valid === 0) {
                            return 'warning';
                        }
                        return null;
                    })
                    ->searchable(),

                TextColumn::make('store_type')
                    ->label('Tipe Toko')
                    ->toggleable()
                    // ->searchable()
                    ->badge()
                    ->state(function ($record) {
                        $retailerCode = $record->retailer_code;
                        
                        if (empty($retailerCode)) return null;

                        // Use cached data loaded in modifyQueryUsing (no N+1 query)
                        $cached = self::getCachedRetailerData($retailerCode);
                        return $cached['sales_attribute'] ?? null;
                    })
                    ->formatStateUsing(fn ($state) => $state ?? 'Tidak Ditemukan')
                    ->color(fn ($state) => match (strtolower($state ?? '')) {
                        'cash' => 'warning',
                        'credit' => 'info',
                        default => 'gray',
                    })
                    ->icon(fn ($state) => match (strtolower($state ?? '')) {
                        'cash' => 'heroicon-o-banknotes',
                        'credit' => 'heroicon-o-credit-card',
                        default => 'heroicon-o-question-mark-circle',
                    }),

                 // Kolom Payment Method - dari master toko (0=Cash, 1=Credit)
                SelectColumn::make('payment_method')
                    ->label('Bayar')
                    ->options([
                        '0' => 'Cash',
                        '1' => 'Credit',
                    ])
                    ->placeholder('-')
                    ->selectablePlaceholder(false)
                    ->disableOptionWhen(function (string $value, $record): bool {
                        // Ambil tipe toko dari master (sales_attribute)
                        $retailerCode = $record->retailer_code;
                        if (empty($retailerCode)) return false;
                        
                        $cached = self::getCachedRetailerData($retailerCode);
                        $salesAttribute = strtolower(trim($cached['sales_attribute'] ?? ''));
                        
                        // Jika toko Cash, disable opsi Credit (value '1')
                        if (in_array($salesAttribute, ['cash', 'tunai', '0', 'cash/ transfer', 'cash/transfer'])) {
                            return $value === '1'; // Disable Credit option
                        }
                        
                        // Jika tidak ada data atau toko Credit, semua opsi boleh
                        return false;
                    })
                    ->rules([
                        function () {
                            return function (string $attribute, $value, \Closure $fail) {
                                // Validasi backend: cek apakah perubahan sesuai dengan master toko
                                $record = \Illuminate\Support\Facades\Request::route('record');
                                if (!$record) return;
                                
                                $retailerCode = $record->retailer_code;
                                if (empty($retailerCode)) return;
                                
                                try {
                                    $retailer = \App\Models\SqlServer\Retailer::where('code', $retailerCode)->first();
                                    if (!$retailer) return;
                                    
                                    $salesAttribute = strtolower(trim((string) $retailer->sales_attribute));
                                    $isCashStore = in_array($salesAttribute, ['cash', 'tunai', '0', 'cash/ transfer', 'cash/transfer']);
                                    
                                    // Jika toko Cash tapi pilih Credit, tolak
                                    if ($isCashStore && $value === '1') {
                                        $fail('Toko ini adalah Cash Store, tidak bisa menggunakan Credit.');
                                    }
                                } catch (\Throwable $e) {
                                    // Ignore validation error jika tidak bisa connect ke SQL Server
                                }
                            };
                        }
                    ])
                    ->sortable()
                    ->searchable(),

                TextColumn::make('gantungan')
                    ->label('Gantungan')
                    ->toggleable()
                    ->badge()
                    ->getStateUsing(function ($record) {
                        $retailerCode = $record->retailer_code;
                        
                        if (empty($retailerCode)) return 0;

                        // Use cached data loaded in modifyQueryUsing (no N+1 query)
                        $arData = self::getCachedArData($retailerCode);
                        
                        // Store di record untuk tooltip
                        $record->ar_data = $arData;
                        
                        return $arData['hutang'] ?? 0;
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
                        if (!$state || $state <= 0) return 'Customer tidak memiliki hutang';
                        $invoiceCount = $record->ar_data['jumlah_invoice'] ?? 1;
                        return "Hutang: Rp " . number_format($state, 0, ',', '.') . 
                               " dari " . $invoiceCount . " invoice";
                    }),

                TextColumn::make('credit_limit')
                    ->label('Credit Limit')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->badge()
                    ->getStateUsing(function ($record) {
                        $retailerCode = $record->retailer_code;
                        
                        if (empty($retailerCode)) return null;

                        // Check store type first - Cash stores don't have credit limit
                        $storeType = self::getStoreType($retailerCode);
                        if (strtolower($storeType ?? '') === 'cash') {
                            return null; // Cash store, no credit limit
                        }

                        // Use cached data loaded in modifyQueryUsing (no N+1 query)
                        $creditData = self::getCachedCreditLimitData($retailerCode);
                        
                        // Store for other columns
                        $record->credit_data = $creditData;
                        
                        return $creditData['credit_limit'] ?? 0;
                    })
                    ->formatStateUsing(function ($state) {
                        if ($state === null) return 'Cash';
                        if ($state <= 0) return 'No Limit';
                        return 'Rp ' . number_format($state, 0, ',', '.');
                    })
                    ->color(function ($state) {
                        if ($state === null) return 'warning'; // Cash
                        if ($state <= 0) return 'gray'; // No limit
                        return 'info';
                    }),

                TextColumn::make('sisa_limit')
                    ->label('Sisa Limit')
                    ->toggleable(isToggledHiddenByDefault: true)
                    ->badge()
                    ->getStateUsing(function ($record) {
                        $retailerCode = $record->retailer_code;
                        
                        if (empty($retailerCode)) return null;

                        // Check store type first - Cash stores don't have credit limit
                        $storeType = self::getStoreType($retailerCode);
                        if (strtolower($storeType ?? '') === 'cash') {
                            return null; // Cash store
                        }

                        $creditData = self::getCachedCreditLimitData($retailerCode);
                        $creditLimit = $creditData['credit_limit'] ?? 0;
                        
                        if ($creditLimit <= 0) {
                            return null; // No limit defined
                        }
                        
                        $arData = self::getCachedArData($retailerCode);
                        $outstanding = $arData['hutang'] ?? 0;
                        
                        // Calculate remaining
                        $remaining = $creditLimit - $outstanding;
                        
                        // Store for tooltip
                        $record->remaining_credit = $remaining;
                        $record->credit_limit_val = $creditLimit;
                        $record->outstanding_val = $outstanding;
                        
                        return $remaining;
                    })
                    ->formatStateUsing(function ($state) {
                        if ($state === null) return '-';
                        return 'Rp ' . number_format($state, 0, ',', '.');
                    })
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        
                        $creditLimit = $record->credit_limit_val ?? 0;
                        if ($creditLimit <= 0) return 'gray';
                        
                        $pct = ($state / $creditLimit) * 100;
                        
                        if ($state <= 0) return 'danger'; // Over limit
                        if ($pct <= 20) return 'warning'; // < 20% remaining
                        return 'success';
                    })
                    ->icon(function ($state) {
                        if ($state === null) return null;
                        if ($state <= 0) return 'heroicon-o-x-circle'; // Over limit
                        return 'heroicon-o-check-circle';
                    })
                    ->tooltip(function ($state, $record) {
                        if ($state === null) return 'Cash store atau tidak ada credit limit';
                        
                        $creditLimit = $record->credit_limit_val ?? 0;
                        $outstanding = $record->outstanding_val ?? 0;
                        
                        return "Credit Limit: Rp " . number_format($creditLimit, 0, ',', '.') .
                               "\nOutstanding: Rp " . number_format($outstanding, 0, ',', '.') .
                               "\nSisa: Rp " . number_format($state, 0, ',', '.');
                    }),

                TextColumn::make('is_special_retailer')
                    ->label('Special')
                    ->toggleable()
                    ->badge()
                    ->formatStateUsing(fn ($state) => $state ? 'Special' : 'Regular')
                    ->color(fn ($state) => $state ? 'success' : 'gray')
                    ->icon(fn ($state) => $state ? 'heroicon-o-star' : 'heroicon-o-user'),

                TextColumn::make('cat1')
                    ->label('Cat1')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'RT' => 'success',
                        'MT' => 'info',
                        default => 'gray',
                    }),

                TextColumn::make('cat2')
                    ->label('Cat2')
                    ->badge(),

                TextColumn::make('sr_code')
                    ->label('SR Code')
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('sr_name')
                    ->label('SR Name')
                    ->limit(20)
                    ->searchable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('principal_stock_keeping_unit')
                    ->label('SKU')
                    ->searchable()
                    ->copyable()
                    ->color(function ($state, $record) {
                        if (empty($state))
                            return null;
                        if ($record->is_sku_valid === false) {
                            return 'danger';
                        }
                        return null;
                    })
                    ->tooltip(function ($state, $record) {
                        if (empty($state))
                            return null;
                        if ($record->is_sku_valid === false) {
                            return 'SKU tidak tersedia di stok gudang';
                        }
                        return null;
                    }),

                TextColumn::make('description')
                    ->label('Description')
                    ->limit(30)
                    ->tooltip(fn($record) => $record->description)
                    ->searchable(),

                TextColumn::make('order_quantity')
                    ->label('Order Qty')
                    ->numeric()
                    ->sortable(),

                TextColumn::make('order_amt')
                    ->label('Order Amt')
                    ->money('IDR')
                    ->sortable(),


                // Harga dari RCM (misal: field price_rcm di tabel/model, atau custom logic)
                TextColumn::make('price_rcm')
                    ->label('Harga RCM')
                    ->money('IDR')
                    ->getStateUsing(function ($record) {
                        // Ambil harga RCM dari tgu_ms_product_Business
                        $sku = $record->principal_stock_keeping_unit;
                        $business = $record->preferred_unit_bisnis;
                        if (!$sku || !$business) return null;
                        $hargaJual = \App\Models\SqlServer\ProductBusiness::query()
                            ->where('SKU_Business', $sku)
                            ->where('Business', $business)
                            ->value('SKU_Hargajual_pcs');
                        if (!$hargaJual) return null;
                        $qty = $record->order_quantity ?? 1;
                        return $hargaJual * $qty;
                    })
                    ->toggleable(isToggledHiddenByDefault: false),

                // Harga dari RCM (misal: field price_rcm di tabel/model, atau custom logic)
                TextColumn::make('price_beli_rcm')
                    ->label('Harga Beli RCM')
                    ->money('IDR')
                    ->getStateUsing(function ($record) {
                        // Ambil harga RCM dari tgu_ms_product_Business
                        $sku = $record->principal_stock_keeping_unit;
                        $business = $record->preferred_unit_bisnis;
                        if (!$sku || !$business) return null;
                        $hargaBeli = \App\Models\SqlServer\ProductBusiness::query()
                            ->where('SKU_Business', $sku)
                            ->where('Business', $business)
                            ->value('SKU_Hargabeli_pcs');
                        if (!$hargaBeli) return null;
                        $qty = $record->order_quantity ?? 1;
                        return $hargaBeli * $qty;
                    })
                    ->toggleable(isToggledHiddenByDefault: false),

                // Margin = 100% - (Harga Beli RCM / Order Amt) * 100%
                TextColumn::make('margin_persen')
                    ->label('Margin (%)')
                    ->badge()
                    ->getStateUsing(function ($record) {
                        $sku = $record->principal_stock_keeping_unit;
                        $business = $record->preferred_unit_bisnis;
                        $orderAmt = (float) ($record->order_amt ?? 0);
                        $qty = (float) ($record->order_quantity ?? 1);
                        
                        if (!$sku || !$business || $orderAmt <= 0 || $qty <= 0) return null;
                        
                        $hargaBeli = \App\Models\SqlServer\ProductBusiness::query()
                            ->where('SKU_Business', $sku)
                            ->where('Business', $business)
                            ->value('SKU_Hargabeli_pcs');
                        
                        if (!$hargaBeli || $hargaBeli <= 0) return null;
                        
                        // Total harga beli = harga beli per pcs * qty
                        $totalHargaBeli = (float) $hargaBeli * $qty;
                        
                        // Margin = 100 - (Harga Beli / Order Amt) * 100
                        $margin = 100 - (($totalHargaBeli / $orderAmt) * 100);
                        
                        return round($margin, 2);
                    })
                    ->formatStateUsing(fn ($state) => $state !== null ? number_format($state, 2) . '%' : '-')
                    ->color(function ($state) {
                        if ($state === null) return 'gray';
                        if ($state < 0) return 'danger';      // Rugi (margin negatif)
                        if ($state < 10) return 'warning';    // Margin kecil (<10%)
                        return 'success';                      // Margin bagus (>=10%)
                    })
                    ->tooltip(fn ($state) => $state !== null 
                        ? "Margin: {$state}% = 100 - (Harga Beli / Order Amt) × 100" 
                        : 'Data harga tidak tersedia')
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('delivered_quantity')
                    ->label('Delivered Qty')
                    ->numeric()
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('invoice_amt')
                    ->label('Invoice Amt')
                    ->money('IDR')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('so_status')
                    ->label('Status')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'Credit Checked' => 'success',
                        'Pending' => 'warning',
                        'Cancelled' => 'danger',
                        default => 'gray',
                    }),

                TextColumn::make('category')
                    ->label('Category')
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_retailer_valid')
                    ->label('Retailer Valid')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                IconColumn::make('is_sku_valid')
                    ->label('SKU Valid')
                    ->boolean()
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('rec_areacode')
                    ->label('Area')
                    ->badge()
                    ->color('info')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('available_stock')
                    ->label('Stok Tersedia')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->placeholder('-')
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(function ($state, $record) {
                        if ($state === null)
                            return 'Belum divalidasi';
                        if ($state <= 0)
                            return 'Stok tidak tersedia';
                        if ($record->order_quantity && $state < $record->order_quantity) {
                            return "Stok kurang: Order {$record->order_quantity}, Tersedia {$state}";
                        }
                        return "Stok mencukupi: {$state}";
                    }),

                // Kolom Unit Bisnis - WAJIB untuk sync ke RCM
                TextColumn::make('preferred_unit_bisnis')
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
                        default => 'gray',
                    })
                    ->placeholder('Belum diset')
                    ->sortable()
                    ->searchable(),

                TextColumn::make('so_status')
                    ->label('Status SO')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('upload_status')
                    ->label('Upload')
                    ->badge()
                    ->color(fn(string $state): string => match ($state) {
                        'pending' => 'warning',
                        'sent' => 'success',
                        'failed' => 'danger',
                        default => 'gray',
                    })
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('import_batch')
                    ->label('Batch')
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('created_at')
                    ->label('Created')
                    ->dateTime('d/m/Y H:i')
                    ->sortable()
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('cat1')
                    ->options([
                        'RT' => 'RT',
                        'MT' => 'MT',
                    ]),
                SelectFilter::make('cat2')
                    ->options([
                        'BZ1' => 'BZ1',
                        'BZ2' => 'BZ2',
                    ]),
                SelectFilter::make('so_status')
                    ->options([
                        'Closed' => 'Closed',
                        'Rejected' => 'Rejected',
                    ]), // Default: hide Rejected
                SelectFilter::make('upload_status')
                    ->options([
                        'pending' => 'Pending',
                        'sent' => 'Sent',
                        'failed' => 'Failed',
                    ]),
                SelectFilter::make('is_retailer_valid')
                    ->label('Status Retailer')
                    ->options([
                        1 => 'Valid',
                        0 => 'Tidak Valid',
                    ]),
                SelectFilter::make('is_sku_valid')
                    ->label('Status SKU')
                    ->options([
                        1 => 'Valid',
                        0 => 'Tidak Valid',
                    ]),
                SelectFilter::make('is_special_retailer')
                    ->label('Tipe Retailer')
                    ->options([
                        1 => '⭐ Special',
                        0 => 'Regular',
                    ]),
            ])
            ->headerActions([
                Action::make('setArea')
                    ->label(function () {
                        $currentArea = \App\Models\SoHead::where('user_id', Auth::id())
                            ->where('upload_status', 'pending')
                            ->whereNotNull('rec_areacode')
                            ->value('rec_areacode');

                        return $currentArea
                            ? "Area: {$currentArea}"
                            : 'Set Area';
                    })
                    ->icon('heroicon-o-map-pin')
                    ->color(fn() => \App\Models\SoHead::where('user_id', Auth::id())
                        ->where('upload_status', 'pending')
                        ->whereNotNull('rec_areacode')
                        ->exists() ? 'success' : 'gray')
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
                                    return config('warehouse.area_options', []);
                                }
                            })
                            ->required()
                            ->native(false)
                            ->searchable()
                            ->helperText('Area akan diterapkan ke semua SO pending'),
                    ])
                    ->action(function (array $data, \Livewire\Component $livewire) {
                        $userId = Auth::id();
                        $areaCode = $data['rec_areacode'];

                        // Get cabang description
                        $comCode = null;
                        try {
                            $cabang = \App\Models\SqlServer\MsCabang::where('cab_code', $areaCode)->first();
                            if ($cabang) {
                                $comCode = $cabang->cab_desc;
                            }
                        } catch (\Throwable $e) {
                            // Ignore
                        }

                        // Update all pending SO
                        $updated = \App\Models\SoHead::where('user_id', $userId)
                            ->where('upload_status', 'pending')
                            ->update([
                                'rec_areacode' => $areaCode,
                                'rec_comcode' => $comCode,
                                'is_sku_valid' => null,
                                'available_stock' => null,
                            ]);

                        Notification::make()
                            ->title("Area berhasil diubah")
                            ->body("{$updated} record SO diupdate ke area {$areaCode}")
                            ->success()
                            ->send();

                        $livewire->dispatch('$refresh');
                    }),

                Action::make('validateAll')
                    ->label('Validasi Lengkap (Retailer + SKU)')
                    ->icon('heroicon-o-check-badge')
                    ->color('success')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi Lengkap Data SO?')
                    ->modalDescription('Proses ini akan validasi Retailer Code, Business Name, Payment Method, dan Stock SKU sekaligus. Proses bisa memakan waktu 5-30 detik tergantung jumlah data.')
                    ->modalSubmitActionLabel('Ya, Validasi Sekarang')
                    ->action(function (\Livewire\Component $livewire) {
                        $userId = Auth::id();

                        // Ambil semua SO yang pending milik user ini
                        $pending = \App\Models\SoHead::where('user_id', $userId)
                            ->where('upload_status', 'pending')
                            ->get();

                        if ($pending->isEmpty()) {
                            $currentUser = \Illuminate\Support\Facades\Auth::user();
                            Notification::make()
                                ->title('Tidak ada SO pending')
                                ->warning()
                                ->sendToDatabase($currentUser)
                                ->send();
                            return;
                        }

                        $errors = [
                            'retailer' => [],
                            'business_name' => [],
                        ];
                        
                        $specialRetailerCount = 0;
                        $specialRetailerCodes = [];

                        // Auto-set preferred_unit_bisnis ke Heinz jika masih kosong
                        $emptyUnitBisnis = $pending->where('preferred_unit_bisnis', null)->count();
                        if ($emptyUnitBisnis > 0) {
                            \App\Models\SoHead::where('user_id', $userId)
                                ->where('upload_status', 'pending')
                                ->whereNull('preferred_unit_bisnis')
                                ->update(['preferred_unit_bisnis' => 'Heinz']);
                        }

                        // Get unique retailer codes
                        $retailerCodes = $pending->pluck('retailer_code')->unique()->filter();

                        try {
                            $rcmRetailers = \App\Models\SqlServer\Retailer::whereIn('code', $retailerCodes)
                                ->get()
                                ->keyBy('code');
                        } catch (\Throwable $e) {
                            $currentUser = \Illuminate\Support\Facades\Auth::user();
                            Notification::make()
                                ->title('Gagal connect ke SQL Server')
                                ->body($e->getMessage())
                                ->danger()
                                ->persistent()
                                ->sendToDatabase($currentUser)
                                ->send();
                            return;
                        }

                        // Update each record
                        foreach ($pending as $so) {
                            $retailer = $rcmRetailers->get($so->retailer_code);

                            $updates = [];
                            $msgAppend = "";

                            // 1. Check Retailer Code
                            if (!$retailer) {
                                $updates['is_retailer_valid'] = false;
                                $updates['is_business_name_valid'] = false;
                                $updates['is_special_retailer'] = null;
                                $msgAppend .= " Retailer code {$so->retailer_code} tidak ditemukan.";
                                $errors['retailer'][] = $so->retailer_code;
                            } else {
                                $updates['is_retailer_valid'] = true;
                                
                                // Cache is_special_retailer from RCM (column name: special_retail)
                                $isSpecial = $retailer->special_retail ? true : false;
                                $updates['is_special_retailer'] = $isSpecial;
                                
                                // Track special retailers
                                if ($isSpecial && !in_array($so->retailer_code, $specialRetailerCodes)) {
                                    $specialRetailerCount++;
                                    $specialRetailerCodes[] = $so->retailer_code;
                                }

                                // 2. Check Business Name
                                $csvName = strtolower(trim($so->business_name));
                                $rcmName = strtolower(trim($retailer->business_name ?? $retailer->name ?? ''));

                                if ($csvName !== $rcmName) {
                                    $updates['is_business_name_valid'] = false;
                                    $rcmDisplayName = $retailer->business_name ?? $retailer->name ?? '-';
                                    $msgAppend .= " Business Name berbeda (CSV: {$so->business_name} vs RCM: {$rcmDisplayName}).";
                                    $errors['business_name'][] = "{$so->retailer_code}: {$so->business_name} → {$rcmDisplayName}";
                                } else {
                                    $updates['is_business_name_valid'] = true;
                                }
                                
                                // 3. Update/Validate payment_method from sales_attribute
                                $attr = strtolower(trim((string) ($retailer->sales_attribute ?? '')));
                                if (!empty($attr)) {
                                    // Tentukan payment method yang benar dari master toko
                                    $correctPaymentMethod = null;
                                    if (in_array($attr, ['cash', 'tunai', '0', 'cash/ transfer', 'cash/transfer'])) {
                                        $correctPaymentMethod = '0'; // Cash
                                    } elseif (in_array($attr, ['credit', 'kredit', 'tempo']) || (is_numeric($attr) && (int)$attr > 0)) {
                                        $correctPaymentMethod = '1'; // Credit
                                    } else {
                                        $correctPaymentMethod = '0'; // Default Cash
                                    }
                                    
                                    // Cek apakah ada ketidaksesuaian (potensi kecurangan)
                                    if (!empty($so->payment_method) && $so->payment_method !== $correctPaymentMethod) {
                                        // Reset ke nilai yang benar
                                        $updates['payment_method'] = $correctPaymentMethod;
                                        $msgAppend .= " Payment method direset dari '{$so->payment_method}' ke '{$correctPaymentMethod}' sesuai master toko.";
                                        $errors['payment_mismatch'][] = "{$so->retailer_code}: {$so->business_name} (diubah ke " . ($correctPaymentMethod === '0' ? 'Cash' : 'Credit') . ")";
                                    } elseif (empty($so->payment_method)) {
                                        // Isi payment_method jika masih kosong
                                        $updates['payment_method'] = $correctPaymentMethod;
                                    }
                                }
                            }

                            if (!empty($msgAppend)) {
                                $updates['upload_message'] = trim(($so->upload_message ?? '') . $msgAppend);
                            }

                            $so->update($updates);
                        }

                        // Show notifications
                        $hasErrors = false;
                        $currentUser = \Illuminate\Support\Facades\Auth::user();

                        // Notifikasi Special Retailer
                        if ($specialRetailerCount > 0) {
                            $specialList = implode(', ', array_slice($specialRetailerCodes, 0, 5));
                            if ($specialRetailerCount > 5) {
                                $specialList .= ", +" . ($specialRetailerCount - 5) . " lainnya";
                            }
                            
                            Notification::make()
                                ->title("⭐ Special Retailer ({$specialRetailerCount})")
                                ->body("Toko khusus (hanya pencatatan, skip validasi):\n{$specialList}")
                                ->success()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        if (!empty($errors['retailer'])) {
                            $hasErrors = true;
                            $uniqueRetailers = array_unique($errors['retailer']);
                            $count = count($uniqueRetailers);
                            $list = implode(', ', array_slice($uniqueRetailers, 0, 5));
                            if ($count > 5)
                                $list .= ", +" . ($count - 5) . " more";

                            Notification::make()
                                ->title("❌ Retailer Tidak Valid ({$count})")
                                ->body("Kode retailer tidak ditemukan di RCM:\n{$list}")
                                ->danger()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        if (!empty($errors['business_name'])) {
                            $hasErrors = true;
                            $uniqueErrors = array_unique($errors['business_name']);
                            $count = count($uniqueErrors);
                            $list = implode("\n", array_slice($uniqueErrors, 0, 5));
                            if ($count > 5)
                                $list .= "\n+" . ($count - 5) . " lainnya";

                            Notification::make()
                                ->title("⚠️ Business Name Berbeda ({$count})")
                                ->body("Nama toko di CSV tidak sama dengan RCM:\n{$list}")
                                ->warning()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        if (!empty($errors['payment_mismatch'])) {
                            $hasErrors = true;
                            $uniqueErrors = array_unique($errors['payment_mismatch']);
                            $count = count($uniqueErrors);
                            $list = implode("\n", array_slice($uniqueErrors, 0, 5));
                            if ($count > 5)
                                $list .= "\n+" . ($count - 5) . " lainnya";

                            Notification::make()
                                ->title("🔒 Payment Method Direset ({$count})")
                                ->body("Payment method tidak sesuai master toko dan telah direset:\n{$list}")
                                ->warning()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        if (!$hasErrors) {
                            Notification::make()
                                ->title('Validasi Selesai')
                                ->body('Semua Retailer Code dan Business Name Valid!')
                                ->success()
                                ->sendToDatabase($currentUser);
                        }

                        // Summary toast notification
                        $summaryParts = [];
                        if ($specialRetailerCount > 0) {
                            $summaryParts[] = "⭐ {$specialRetailerCount} Special";
                        }
                        if (!empty($errors['retailer'])) {
                            $summaryParts[] = "❌ " . count(array_unique($errors['retailer'])) . " Invalid";
                        }
                        if (!empty($errors['business_name'])) {
                            $summaryParts[] = "⚠️ " . count(array_unique($errors['business_name'])) . " Nama Beda";
                        }
                        if (!empty($errors['payment_mismatch'])) {
                            $summaryParts[] = "🔒 " . count(array_unique($errors['payment_mismatch'])) . " Payment Direset";
                        }
                        
                        $summaryText = empty($summaryParts) ? 'Semua data valid.' : implode(' | ', $summaryParts);
                        
                        Notification::make()
                            ->title($hasErrors ? 'Validasi Retailer Selesai dengan Isu' : 'Validasi Retailer Sukses')
                            ->body($summaryText)
                            ->status($hasErrors ? 'warning' : 'success')
                            ->sendToDatabase($currentUser)
                            ->send();

                        // ===========================
                        // STEP 2: VALIDASI SKU STOCK
                        // ===========================
                        
                        Notification::make()
                            ->title('Memulai validasi SKU Stock...')
                            ->body('Mohon tunggu, proses sedang berjalan.')
                            ->info()
                            ->send();

                        $skuErrors = [];
                        $noAreaErrors = [];

                        // Group SO by area
                        $groupedByArea = $pending->groupBy('rec_areacode');

                        foreach ($groupedByArea as $areaCode => $soRecords) {
                            // Skip jika area kosong
                            if (empty($areaCode)) {
                                foreach ($soRecords as $so) {
                                    $so->update([
                                        'is_sku_valid' => null,
                                        'available_stock' => null,
                                    ]);
                                    $noAreaErrors[] = $so->so_number;
                                }
                                continue;
                            }

                            // Get unique SKUs for this area
                            $skuCodes = $soRecords->pluck('principal_stock_keeping_unit')->unique()->filter();

                            if ($skuCodes->isEmpty()) {
                                continue;
                            }

                            try {
                                $skuList = $skuCodes->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")->implode(',');

                                // Query stock dari temp_stock_sku - ambil record terbaru per SKU
                                $sql = "
                                    SELECT 
                                        sku_order,
                                        stock_akhir
                                    FROM (
                                        SELECT 
                                            sku_order,
                                            stock_akhir,
                                            ROW_NUMBER() OVER (
                                                PARTITION BY sku_order
                                                ORDER BY created_at DESC
                                            ) AS RN
                                        FROM temp_stock_sku WITH (NOLOCK)
                                        WHERE sku_order IN ({$skuList})
                                          AND areacode = '{$areaCode}'
                                    ) sub
                                    WHERE sub.RN = 1
                                ";
                                
                                $stockData = collect(\Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                                    ->select($sql))
                                    ->keyBy(fn($item) => strtolower(trim($item->sku_order)));

                                // Update each record
                                foreach ($soRecords as $so) {
                                    $sku = strtolower(trim($so->principal_stock_keeping_unit ?? ''));
                                    
                                    if (empty($sku)) {
                                        $so->update([
                                            'is_sku_valid' => null, 
                                            'available_stock' => null,
                                        ]);
                                        continue;
                                    }
                                    
                                    $stockRecord = $stockData->get($sku);
                                    $totalStock = $stockRecord ? (int) $stockRecord->stock_akhir : 0;
                                    $isValid = $totalStock > 0;
                                    
                                    $updates = [
                                        'is_sku_valid' => $isValid,
                                        'available_stock' => $totalStock,
                                    ];

                                    if (!$isValid) {
                                        $skuErrors[] = $so->principal_stock_keeping_unit;
                                        $msgAppend = " SKU {$so->principal_stock_keeping_unit} tidak tersedia di stok area {$areaCode}.";
                                        $updates['upload_message'] = trim(($so->upload_message ?? '') . $msgAppend);
                                    }

                                    $so->update($updates);
                                }

                            } catch (\Throwable $e) {
                                $currentUser = \Illuminate\Support\Facades\Auth::user();
                                Notification::make()
                                    ->title('Gagal validasi SKU di area ' . $areaCode)
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->persistent()
                                    ->sendToDatabase($currentUser)
                                    ->send();
                                continue;
                            }
                        } // end foreach area
            
                        // Show SKU notifications
                        if (!empty($noAreaErrors)) {
                            $count = count(array_unique($noAreaErrors));
                            Notification::make()
                                ->title("⚠️ SO Tanpa Area ({$count})")
                                ->body('Beberapa SO tidak memiliki area. Pilih area saat import untuk validasi stok.')
                                ->warning()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        if (!empty($skuErrors)) {
                            $hasErrors = true;
                            $uniqueSkuErrors = array_unique($skuErrors);
                            $count = count($uniqueSkuErrors);
                            $list = implode(', ', array_slice($uniqueSkuErrors, 0, 5));
                            if ($count > 5)
                                $list .= ", +" . ($count - 5) . " more";

                            Notification::make()
                                ->title("❌ SKU Tidak Valid ({$count})")
                                ->body("SKU tidak ditemukan atau stok habis di gudang:\n{$list}")
                                ->danger()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        // Final summary notification
                        $finalSummaryParts = [];
                        if ($specialRetailerCount > 0) {
                            $finalSummaryParts[] = "⭐ {$specialRetailerCount} Special Retailer";
                        }
                        if (!empty($errors['retailer'])) {
                            $finalSummaryParts[] = "❌ " . count(array_unique($errors['retailer'])) . " Retailer Invalid";
                        }
                        if (!empty($errors['business_name'])) {
                            $finalSummaryParts[] = "⚠️ " . count(array_unique($errors['business_name'])) . " Nama Beda";
                        }
                        if (!empty($errors['payment_mismatch'])) {
                            $finalSummaryParts[] = "🔒 " . count(array_unique($errors['payment_mismatch'])) . " Payment Direset";
                        }
                        if (!empty($skuErrors)) {
                            $finalSummaryParts[] = "📦 " . count(array_unique($skuErrors)) . " SKU Invalid";
                        }
                        if (!empty($noAreaErrors)) {
                            $finalSummaryParts[] = "⚠️ " . count(array_unique($noAreaErrors)) . " Tanpa Area";
                        }
                        
                        $finalSummaryText = empty($finalSummaryParts) ? 'Semua validasi berhasil! ✅' : implode(' | ', $finalSummaryParts);
                        
                        Notification::make()
                            ->title($hasErrors ? '✅ Validasi Lengkap Selesai (Ada Isu)' : '✅ Validasi Lengkap Sukses!')
                            ->body($finalSummaryText)
                            ->status($hasErrors ? 'warning' : 'success')
                            ->persistent()
                            ->send();

                        $livewire->dispatch('$refresh');

                    }),

                Action::make('validateSku')
                    ->label('Validasi SKU Stock')
                    ->icon('heroicon-o-cube')
                    ->color('warning')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi SKU Stock?')
                    ->modalDescription('Proses ini akan mengecek semua SKU ke database SQL Server untuk memastikan stok tersedia.')
                    ->modalSubmitActionLabel('Ya, Validasi Sekarang')
                    ->action(function (\Livewire\Component $livewire) {
                        $userId = Auth::id();

                        // Ambil semua SO pending milik user ini
                        $pending = \App\Models\SoHead::where('user_id', $userId)
                            ->where('upload_status', 'pending')
                            ->get();

                        if ($pending->isEmpty()) {
                            $currentUser = \Illuminate\Support\Facades\Auth::user();
                            Notification::make()
                                ->title('Tidak ada SO pending')
                                ->warning()
                                ->sendToDatabase($currentUser)
                                ->send();
                            return;
                        }

                        $errors = [];
                        $noAreaErrors = [];

                        // Group SO by area
                        $groupedByArea = $pending->groupBy('rec_areacode');

                        foreach ($groupedByArea as $areaCode => $soRecords) {
                            // Skip jika area kosong
                            if (empty($areaCode)) {
                                foreach ($soRecords as $so) {
                                    $so->update([
                                        'is_sku_valid' => null,
                                        'available_stock' => null,
                                    ]);
                                    $noAreaErrors[] = $so->so_number;
                                }
                                continue;
                            }

                            // Get unique SKUs for this area
                            $skuCodes = $soRecords->pluck('principal_stock_keeping_unit')->unique()->filter();

                            if ($skuCodes->isEmpty()) {
                                continue;
                            }

                            try {
                                $skuList = $skuCodes->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")->implode(',');

                                // Query stock dari temp_stock_sku - ambil record terbaru per SKU
                                // Logic: Jika ada 2 SKU sama tapi beda waktu, ambil yang created_at terbaru
                                $sql = "
                                    SELECT 
                                        sku_order,
                                        stock_akhir
                                    FROM (
                                        SELECT 
                                            sku_order,
                                            stock_akhir,
                                            ROW_NUMBER() OVER (
                                                PARTITION BY sku_order
                                                ORDER BY created_at DESC
                                            ) AS RN
                                        FROM temp_stock_sku WITH (NOLOCK)
                                        WHERE sku_order IN ({$skuList})
                                          AND areacode = '{$areaCode}'
                                    ) sub
                                    WHERE sub.RN = 1
                                ";
                                
                                $stockData = collect(\Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                                    ->select($sql))
                                    ->keyBy(fn($item) => strtolower(trim($item->sku_order)));

                                // Update each record
                                foreach ($soRecords as $so) {
                                    $sku = strtolower(trim($so->principal_stock_keeping_unit ?? ''));
                                    
                                    if (empty($sku)) {
                                        $so->update([
                                            'is_sku_valid' => null, 
                                            'available_stock' => null,
                                        ]);
                                        continue;
                                    }
                                    
                                    $stockRecord = $stockData->get($sku);
                                    $totalStock = $stockRecord ? (int) $stockRecord->stock_akhir : 0;
                                    $isValid = $totalStock > 0;
                                    
                                    $updates = [
                                        'is_sku_valid' => $isValid,
                                        'available_stock' => $totalStock,
                                    ];

                                    if (!$isValid) {
                                        $errors[] = $so->principal_stock_keeping_unit;
                                        $msgAppend = " SKU {$so->principal_stock_keeping_unit} tidak tersedia di stok area {$areaCode}.";
                                        $updates['upload_message'] = trim(($so->upload_message ?? '') . $msgAppend);
                                    }

                                    $so->update($updates);
                                }

                            } catch (\Throwable $e) {
                                $currentUser = \Illuminate\Support\Facades\Auth::user();
                                Notification::make()
                                    ->title('Gagal connect ke SQL Server')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->persistent()
                                    ->sendToDatabase($currentUser)
                                    ->send();
                                return;
                            }
                        } // end foreach area
            
                        // Show notifications
                        $currentUser = \Illuminate\Support\Facades\Auth::user();

                        if (!empty($noAreaErrors)) {
                            $count = count(array_unique($noAreaErrors));
                            $title = "⚠️ SO Tanpa Area ({$count})";
                            $body = 'Beberapa SO tidak memiliki area. Pilih area saat import untuk validasi stok.';
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->warning()
                                ->persistent()
                                ->sendToDatabase($currentUser);
                        }

                        if (!empty($errors)) {
                            $uniqueErrors = array_unique($errors);
                            $count = count($uniqueErrors);
                            $list = implode(', ', array_slice($uniqueErrors, 0, 5));
                            if ($count > 5)
                                $list .= ", +" . ($count - 5) . " more";

                            $title = "❌ SKU Tidak Valid ({$count})";
                            $body = "SKU tidak ditemukan atau stok habis di gudang:\n{$list}";
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->danger()
                                ->persistent()
                                ->sendToDatabase($currentUser);

                            Notification::make()
                                ->title('Validasi SKU Selesai dengan Isu')
                                ->body('Cek notifikasi untuk detail kesalahan.')
                                ->warning()
                                ->sendToDatabase($currentUser)
                                ->send();
                        } else if (empty($noAreaErrors)) {
                            $title = 'Validasi SKU Sukses';
                            $body = 'Semua SKU memiliki stok tersedia!';
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->success()
                                ->sendToDatabase($currentUser);

                            Notification::make()
                                ->title('Validasi SKU Sukses')
                                ->body('Semua SKU valid dan memiliki stok.')
                                ->success()
                                ->sendToDatabase($currentUser)
                                ->send();
                        }
                    }),
                    ImportAction::make()
                        ->label('Import SO')
                        ->icon('heroicon-o-arrow-up-tray')
                        ->color('primary')
                        ->importer(SoHeadImporter::class)
                        ->options([
                            'user_id' => auth()->id(),
                            'import_batch' => now()->format('Ymd-His'),
                        ])
                        ->chunkSize(500)
                        ->maxRows(15000),
                        
                    Action::make('sendAllPending')
                        ->label('Kirim Semua ke RCM')
                        ->icon('heroicon-o-paper-airplane')
                        ->color('warning')
                        ->modalHeading('Kirim Semua SO Pending ke RCM?')
                        ->modalDescription('Semua SO yang sudah divalidasi akan dikirim ke database RCM dengan area yang dipilih.')
                        ->form([
                            \Filament\Forms\Components\Select::make('rec_areacode')
                                ->label('Pilih Area Tujuan RCM')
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
                                ->helperText('Area yang akan digunakan untuk semua SO yang dikirim'),
                        ])
                        ->action(function (array $data, \Livewire\Component $livewire) {
                            $forcedAreaCode = $data['rec_areacode'] ?? null;
                            $userId = Auth::id();
                            $pendingSO = \App\Models\SoHead::where('user_id', $userId)
                                ->where('upload_status', 'pending')
                                ->whereNotNull('rec_areacode')
                                ->where('is_sku_valid', true)
                                ->get();
                            
                            if ($pendingSO->isEmpty()) {
                                Notification::make()
                                    ->title('Tidak ada SO valid untuk dikirim')
                                    ->body('Pastikan SO sudah divalidasi.')
                                    ->warning()
                                    ->send();
                                return;
                            }
                            
                            // ========== VALIDASI GANTUNGAN ==========
                            $retailersWithGantungan = [];
                            $cleanRecords = $pendingSO->filter(function ($record) use (&$retailersWithGantungan) {
                                $retailerCode = $record->retailer_code;
                                
                                if (isset($retailersWithGantungan[$retailerCode])) {
                                    return false;
                                }
                                
                                $outstanding = self::getRetailerOutstanding($retailerCode);
                                if ($outstanding > 0) {
                                    $retailersWithGantungan[$retailerCode] = [
                                        'name' => $record->business_name,
                                        'outstanding' => $outstanding,
                                    ];
                                    return false;
                                }
                                
                                return true;
                            });
                            
                            if (!empty($retailersWithGantungan)) {
                                $gantunganList = collect($retailersWithGantungan)
                                    ->take(5)
                                    ->map(fn($r, $code) => "• {$r['name']} ({$code}): Rp " . number_format($r['outstanding'], 0, ',', '.'))
                                    ->implode("\n");
                                
                                $skippedCount = $pendingSO->count() - $cleanRecords->count();
                                
                                Notification::make()
                                    ->title('⚠️ SO dengan Gantungan Dilewati')
                                    ->body("{$skippedCount} SO dilewati karena customer memiliki hutang:\n\n{$gantunganList}")
                                    ->warning()
                                    ->persistent()
                                    ->send();
                            }
                            // ========================================
                            
                            // ========== VALIDASI DUPLICATE SO ==========
                            $existingSoInRcm = self::getExistingSoNumbersInRcm();
                            $duplicateSoNumbers = [];
                            
                            $noDuplicateRecords = $cleanRecords->filter(function ($record) use ($existingSoInRcm, &$duplicateSoNumbers) {
                                $soNumber = $record->so_number;
                                
                                if (in_array($soNumber, $existingSoInRcm)) {
                                    if (!in_array($soNumber, $duplicateSoNumbers)) {
                                        $duplicateSoNumbers[] = $soNumber;
                                    }
                                    return false;
                                }
                                
                                return true;
                            });
                            
                            if (!empty($duplicateSoNumbers)) {
                                $duplicateList = collect($duplicateSoNumbers)
                                    ->take(5)
                                    ->map(fn($so) => "• {$so}")
                                    ->implode("\n");
                                
                                $skippedDuplicateCount = $cleanRecords->count() - $noDuplicateRecords->count();
                                $totalDuplicates = count($duplicateSoNumbers);
                                
                                Notification::make()
                                    ->title('⚠️ SO Sudah Ada di RCM Dilewati')
                                    ->body("{$skippedDuplicateCount} SO dilewati karena sudah ada di RCM:\n\n{$duplicateList}" . ($totalDuplicates > 5 ? "\n... +" . ($totalDuplicates - 5) . " lainnya" : ""))
                                    ->warning()
                                    ->persistent()
                                    ->send();
                            }
                            
                            $cleanRecords = $noDuplicateRecords;
                            // ==========================================
                            
                            if ($cleanRecords->isEmpty()) {
                                Notification::make()
                                    ->title('❌ Tidak Ada SO yang Bisa Dikirim')
                                    ->body('Semua SO memiliki gantungan atau sudah ada di RCM.')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                                return;
                            }
                            
                            /** @var \App\Services\SoSyncService $service */
                            $service = app(\App\Services\SoSyncService::class);
                            $result = $service->syncMultiple($cleanRecords->pluck('id')->toArray(), $forcedAreaCode);
                            
                            // ========== DUAL-PATH: Send to Invoice Path ==========
                            /** @var \App\Services\SoInvoiceService $invoiceService */
                            $invoiceService = app(\App\Services\SoInvoiceService::class);
                            $invoiceResults = $invoiceService->batchProcessToInvoice($cleanRecords->pluck('so_number')->toArray());
                            // ====================================================
                            
                            Notification::make()
                                ->title('Kirim Semua Selesai (Dual-Path)')
                                ->body("Ordertake - Berhasil: {$result['success']}, Gagal: {$result['failed']}\nInvoice - Berhasil: {$invoiceResults['success']}, Gagal: {$invoiceResults['failed']}")
                                ->success()
                                ->send();
                        }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make(),
                Action::make('sendOne')
                    ->label('Kirim ke RCM')
                    ->icon('heroicon-m-arrow-up-tray')
                    ->color('success')
                    ->visible(fn (\App\Models\SoHead $record) => $record->upload_status !== 'sent')
                    ->form([
                        \Filament\Forms\Components\Select::make('rec_areacode')
                            ->label('Pilih Area Tujuan RCM')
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
                            ->helperText('Area yang akan digunakan untuk pengiriman ke RCM'),
                    ])
                    ->action(function (\App\Models\SoHead $record, array $data, \Livewire\Component $livewire) {
                        $forcedAreaCode = $data['rec_areacode'] ?? null;
                        $retailerCode = $record->retailer_code;
                        
                        // ========== VALIDASI GANTUNGAN ==========
                        $outstanding = self::getRetailerOutstanding($retailerCode);
                        
                        if ($outstanding > 0) {
                            $title = '❌ Tidak Dapat Mengirim SO';
                            $body = "Customer {$record->business_name} ({$retailerCode}) memiliki GANTUNGAN sebesar:\n\nRp " . number_format($outstanding, 0, ',', '.') . "\n\nLunasi terlebih dahulu sebelum mengirim SO baru.";
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->danger()
                                ->persistent()
                                ->sendToDatabase(Auth::user())
                                ->send();
                            return;
                        }
                        // ========================================
                        
                        // ========== VALIDASI CREDIT LIMIT (BLOCKING) ==========
                        // Calculate total order value for this SO (all SKUs with same so_number)
                        $totalOrderValue = \App\Models\SoHead::where('so_number', $record->so_number)
                            ->where('retailer_code', $record->retailer_code)
                            ->where('user_id', $record->user_id)
                            ->whereIn('upload_status', ['pending', null])
                            ->sum('order_amt');
                        
                        $creditValidation = self::validateCreditLimit($retailerCode, $totalOrderValue);
                        
                        // Credit limit validation is now BLOCKING - cannot send if exceeded
                        if (!$creditValidation['valid']) {
                            $title = '❌ Credit Limit Terlampaui';
                            $body = "Customer {$record->business_name} ({$retailerCode}):\n\n{$creditValidation['error']}\n\nSO tidak dapat dikirim. Hubungi finance untuk menaikkan limit atau lunasi invoice yang ada.";
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->danger()
                                ->persistent()
                                ->send();
                            return;
                        }
                        // ======================================================
                        
                        // ========== VALIDASI MINIMUM ORDER ==========
                        if ($totalOrderValue < 55000) {
                            $title = '❌ Nilai Order Tidak Mencukupi';
                            $body = "SO {$record->so_number}:\n\nNilai order Rp " . number_format($totalOrderValue, 0, ',', '.') . "\n\nMinimal order adalah Rp 55.000";
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->danger()
                                ->persistent()
                                ->sendToDatabase(Auth::user())
                                ->send();
                            return;
                        }
                        // ============================================
                        
                        // ========== VALIDASI STOCK AVAILABILITY ==========
                        $soItems = \App\Models\SoHead::where('so_number', $record->so_number)
                            ->where('user_id', $record->user_id)
                            ->get();
                        
                        $stockErrors = [];
                        $zeroValueSkus = [];
                        
                        foreach ($soItems as $item) {
                            // Check if SKU has zero value
                            if (empty($item->order_amt) || $item->order_amt <= 0) {
                                $zeroValueSkus[] = "SKU {$item->sku}: Nilai order = 0";
                            }
                            
                            // Check stock availability
                            if (isset($item->order_qty_pcs) && $item->order_qty_pcs > 0) {
                                try {
                                    $areaCode = $item->rec_areacode ?? $forcedAreaCode;
                                    if ($areaCode) {
                                        $stock = \App\Models\SqlServer\StockGudang::where('sku', $item->sku)
                                            ->where('area_code', $areaCode)
                                            ->value('available_stock');
                                        
                                        if ($stock !== null && $item->order_qty_pcs > $stock) {
                                            $stockErrors[] = "SKU {$item->sku}: Minta {$item->order_qty_pcs} pcs, Stock tersedia: {$stock} pcs";
                                        }
                                    }
                                } catch (\Throwable $e) {
                                    \Illuminate\Support\Facades\Log::error("Stock check failed for SKU {$item->sku}: " . $e->getMessage());
                                }
                            }
                        }
                        
                        // Block if insufficient stock
                        if (!empty($stockErrors)) {
                            $errorMessage = "SO {$record->so_number} tidak dapat dikirim.\n\nStock tidak mencukupi:\n\n";
                            $errorMessage .= implode("\n", array_slice($stockErrors, 0, 5));
                            if (count($stockErrors) > 5) {
                                $errorMessage .= "\n\n... dan " . (count($stockErrors) - 5) . " SKU lainnya";
                            }
                            
                            Notification::make()
                                ->title('🚫 Stock Tidak Cukup')
                                ->body($errorMessage)
                                ->danger()
                                ->persistent()
                                ->sendToDatabase(Auth::user())
                                ->send();
                            return;
                        }
                        
                        // Block if any SKU has zero value
                        if (!empty($zeroValueSkus)) {
                            $errorMessage = "SO {$record->so_number} tidak dapat dikirim.\n\nAda SKU dengan nilai 0:\n\n";
                            $errorMessage .= implode("\n", array_slice($zeroValueSkus, 0, 5));
                            if (count($zeroValueSkus) > 5) {
                                $errorMessage .= "\n\n... dan " . (count($zeroValueSkus) - 5) . " SKU lainnya";
                            }
                            
                            Notification::make()
                                ->title('⚠️ SKU Nilai 0')
                                ->body($errorMessage)
                                ->warning()
                                ->persistent()
                                ->sendToDatabase(Auth::user())
                                ->send();
                            return;
                        }
                        // ================================================
                        
                        // ========== VALIDASI DUPLICATE SO (SUDAH DI RCM) ==========
                        if (self::isSoNumberInRcm($record->so_number)) {
                            $title = '❌ SO Sudah Ada di RCM';
                            $body = "SO {$record->so_number} sudah pernah dikirim ke RCM.\n\nTidak dapat mengirim SO yang sama dua kali.";
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->danger()
                                ->persistent()
                                ->sendToDatabase(Auth::user())
                                ->send();
                            return;
                        }
                        // ========================================================
                        
                        // Notifikasi mulai proses
                        Notification::make()
                            ->title('🔄 Memproses...')
                            ->body("Mengirim SO {$record->so_number} ke RCM...")
                            ->info()
                            ->send();
                        
                        // ========== DUAL-PATH: Send to both Ordertake & Invoice ==========
                        $ordertakeSuccess = false;
                        $invoiceSuccess = false;
                        $orderCodeH = null;
                        $invoiceOrderCode = null;
                        $errors = [];
                        
                        // PATH 1: Ordertake (existing)
                        /** @var \App\Services\SoSyncService $syncService */
                        $syncService = app(\App\Services\SoSyncService::class);
                        $syncResult = $syncService->syncToRcm($record, false, $forcedAreaCode);
                        
                        if ($syncResult['success']) {
                            $ordertakeSuccess = true;
                            $orderCodeH = $syncResult['order_code_h'];
                        } else {
                            $errors[] = "Ordertake: {$syncResult['error']}";
                        }
                        
                        // PATH 2: Invoice Approval (new)
                        /** @var \App\Services\SoInvoiceService $invoiceService */
                        $invoiceService = app(\App\Services\SoInvoiceService::class);
                        try {
                            $invoiceResult = $invoiceService->processSoToInvoice($record->so_number);
                            if ($invoiceResult['success'] ?? false) {
                                $invoiceSuccess = true;
                                $invoiceOrderCode = $invoiceResult['order_code_h'];
                            } else {
                                $errors[] = "Invoice: " . ($invoiceResult['message'] ?? 'Gagal generate order code');
                            }
                        } catch (\Throwable $e) {
                            $errors[] = "Invoice: {$e->getMessage()}";
                        }
                        // ==================================================================
                        
                        // Show result notification
                        if ($ordertakeSuccess && $invoiceSuccess) {
                            $title = '✅ Berhasil Dikirim (Dual-Path)';
                            $body = "SO: {$record->so_number}\n✓ Ordertake: {$orderCodeH}\n✓ Invoice: {$invoiceOrderCode}\nArea: {$forcedAreaCode}";
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->success()
                                ->sendToDatabase(Auth::user())
                                ->send();
                        } elseif ($ordertakeSuccess) {
                            $invoiceErrors = array_filter($errors, fn($e) => str_contains($e, 'Invoice'));
                            $title = '⚠️ Sebagian Berhasil (Ordertake Only)';
                            $body = "SO: {$record->so_number}\n✓ Ordertake: {$orderCodeH}\n✗ Invoice: Gagal\nError: " . implode(', ', $invoiceErrors);
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->warning()
                                ->persistent()
                                ->sendToDatabase(Auth::user())
                                ->send();
                        } elseif ($invoiceSuccess) {
                            $ordertakeErrors = array_filter($errors, fn($e) => str_contains($e, 'Ordertake'));
                            $title = '⚠️ Sebagian Berhasil (Invoice Only)';
                            $body = "SO: {$record->so_number}\n✗ Ordertake: Gagal\n✓ Invoice: {$invoiceOrderCode}\nError: " . implode(', ', $ordertakeErrors);
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->warning()
                                ->persistent()
                                ->sendToDatabase(Auth::user())
                                ->send();
                        } else {
                            $title = '❌ Gagal Mengirim (Kedua Path)';
                            $body = "SO: {$record->so_number}\nError:\n" . implode("\n", $errors);
                            
                            Notification::make()
                                ->title($title)
                                ->body($body)
                                ->danger()
                                ->persistent()
                                ->sendToDatabase(Auth::user())
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // =====================================================
                    // BULK ACTION: VALIDASI STOCK YANG DIPILIH (menggunakan temp_stock_sku)
                    // =====================================================
                    \Filament\Actions\BulkAction::make('validateSelectedStock')
                        ->label('🔍 Validasi Stock')
                        ->icon('heroicon-o-cube')
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalHeading('Validasi Stock SO yang Dipilih')
                        ->modalDescription('Sistem akan mengecek ketersediaan stok dari temp_stock_sku.')
                        ->modalSubmitActionLabel('Ya, Validasi Sekarang')
                        ->action(function (\Illuminate\Support\Collection $records) {
                            if ($records->isEmpty()) {
                                \Filament\Notifications\Notification::make()
                                    ->title('Tidak ada SO dipilih')
                                    ->warning()
                                    ->send();
                                return;
                            }

                            $errors = [];
                            $noAreaErrors = [];

                            // Get all unique retailer codes to batch query payment methods
                            $retailerCodes = $records->pluck('retailer_code')->unique()->filter()->map(fn($c) => trim($c));
                            $retailerPaymentMethods = collect();
                            
                            if ($retailerCodes->isNotEmpty()) {
                                try {
                                    // Query semua retailer sekaligus
                                    $retailers = \Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                                        ->table('tgu_ms_retailer')
                                        ->whereIn('code', $retailerCodes->toArray())
                                        ->select('code', 'sales_attribute')
                                        ->get();
                                    
                                    // Map payment method berdasarkan sales_attribute
                                    // Format: 0 = Cash, 12 = Credit (terms langsung)
                                    $retailerPaymentMethods = $retailers->mapWithKeys(function ($r) {
                                        $attr = strtolower(trim((string) $r->sales_attribute));
                                        
                                        // Cash types -> 0
                                        if (in_array($attr, ['cash', 'tunai', '0', 'cash/ transfer', 'cash/transfer'])) {
                                            return [trim($r->code) => 0];
                                        }
                                        
                                        // Credit types -> 12 (terms 12 hari)
                                        if (in_array($attr, ['credit', 'kredit', 'tempo']) || (is_numeric($attr) && (int)$attr > 0)) {
                                            return [trim($r->code) => 12];
                                        }
                                        
                                        return [trim($r->code) => 0]; // Default Cash
                                    });
                                } catch (\Throwable $e) {
                                    \Illuminate\Support\Facades\Log::warning("Failed to get retailer payment methods: " . $e->getMessage());
                                }
                            }

                            // Group by area
                            $groupedByArea = $records->groupBy('rec_areacode');

                            foreach ($groupedByArea as $areaCode => $soRecords) {
                                if (empty($areaCode)) {
                                    foreach ($soRecords as $so) {
                                        $retailerCode = trim($so->retailer_code ?? '');
                                        $paymentMethod = $retailerPaymentMethods->get($retailerCode); // NULL jika tidak ditemukan
                                        $so->update([
                                            'is_sku_valid' => null,
                                            'available_stock' => null,
                                            'preferred_unit_bisnis' => 'Heinz', // Auto-set default unit bisnis
                                            'payment_method' => $paymentMethod, // 0=Cash, 12=Credit dari master toko
                                        ]);
                                        $noAreaErrors[] = $so->so_number;
                                    }
                                    continue;
                                }

                                $skuCodes = $soRecords->pluck('principal_stock_keeping_unit')->unique()->filter();
                                if ($skuCodes->isEmpty()) continue;

                                try {
                                    $skuList = $skuCodes->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")->implode(',');
                                    
                                    // Query dari temp_stock_sku - Ambil record terbaru per SKU per Area
                                    // Logic: Jika ada 2 SKU sama tapi beda waktu, ambil yang created_at terbaru
                                    $sql = "
                                        SELECT 
                                            sku_order,
                                            stock_akhir
                                        FROM (
                                            SELECT 
                                                sku_order,
                                                stock_akhir,
                                                ROW_NUMBER() OVER (
                                                    PARTITION BY sku_order
                                                    ORDER BY created_at DESC
                                                ) AS RN
                                            FROM temp_stock_sku WITH (NOLOCK)
                                            WHERE sku_order IN ({$skuList})
                                              AND areacode = '{$areaCode}'
                                        ) sub
                                        WHERE sub.RN = 1
                                    ";
                                    
                                    $stockData = collect(\Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                                        ->select($sql))
                                        ->keyBy(fn($item) => strtolower(trim($item->sku_order)));

                                    foreach ($soRecords as $so) {
                                        $sku = strtolower(trim($so->principal_stock_keeping_unit ?? ''));
                                        $retailerCode = trim($so->retailer_code ?? '');
                                        $paymentMethod = $retailerPaymentMethods->get($retailerCode); // NULL jika tidak ditemukan
                                        
                                        if (empty($sku)) {
                                            $so->update([
                                                'is_sku_valid' => null,
                                                'available_stock' => null,
                                                'preferred_unit_bisnis' => 'Heinz', // Auto-set default unit bisnis
                                                'payment_method' => $paymentMethod, // 0=Cash, 12=Credit dari master toko
                                            ]);
                                            continue;
                                        }

                                        $stockRecord = $stockData->get($sku);
                                        $totalStock = $stockRecord ? (int) $stockRecord->stock_akhir : 0;
                                        $isValid = $totalStock > 0;

                                        $updates = [
                                            'is_sku_valid' => $isValid,
                                            'available_stock' => $totalStock,
                                            'preferred_unit_bisnis' => 'Heinz', // Auto-set default unit bisnis
                                            'payment_method' => $paymentMethod, // 0=Cash, 12=Credit dari master toko
                                        ];

                                        if (!$isValid) {
                                            $errors[] = $so->principal_stock_keeping_unit;
                                            $updates['upload_message'] = trim(($so->upload_message ?? '') . " SKU {$so->principal_stock_keeping_unit} tidak tersedia di stok area {$areaCode}.");
                                        }

                                        $so->update($updates);
                                    }
                                } catch (\Throwable $e) {
                                    \Filament\Notifications\Notification::make()
                                        ->title('Gagal connect ke SQL Server')
                                        ->body($e->getMessage())
                                        ->danger()
                                        ->send();
                                    return;
                                }
                            }

                            // Notifications
                            $totalRecords = $records->count();

                            if (!empty($noAreaErrors)) {
                                $count = count(array_unique($noAreaErrors));
                                \Filament\Notifications\Notification::make()
                                    ->title("⚠️ SO Tanpa Area ({$count})")
                                    ->body('Beberapa SO tidak memiliki area. Pilih area terlebih dahulu.')
                                    ->warning()
                                    ->send();
                            }

                            if (!empty($errors)) {
                                $uniqueErrors = array_unique($errors);
                                $count = count($uniqueErrors);
                                $list = implode(', ', array_slice($uniqueErrors, 0, 5));
                                if ($count > 5) $list .= ", +" . ($count - 5) . " lainnya";

                                \Filament\Notifications\Notification::make()
                                    ->title("❌ SKU Tidak Valid ({$count})")
                                    ->body("SKU tidak ditemukan atau stok habis:\n{$list}")
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            } else if (empty($noAreaErrors)) {
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Validasi Stock Sukses')
                                    ->body("{$totalRecords} SO telah divalidasi dari temp_stock_sku. Semua SKU memiliki stok!")
                                    ->success()
                                    ->send();
                            }
                        }),
                    
                    \Filament\Actions\BulkAction::make('sendSelected')
                        ->label('Kirim yang dipilih ke RCM')
                        ->icon('heroicon-m-arrow-up-tray')
                        ->color('success')
                        ->modalHeading('Kirim SO yang Dipilih ke RCM?')
                        ->modalDescription('SO yang dipilih dan sudah divalidasi akan dikirim ke database RCM dengan area yang dipilih.')
                        ->form([
                            \Filament\Forms\Components\Select::make('rec_areacode')
                                ->label('Pilih Area Tujuan RCM')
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
                                ->helperText('Area yang akan digunakan untuk SO yang dipilih'),
                        ])
                        ->action(function (\Illuminate\Support\Collection $records, array $data) {
                            $forcedAreaCode = $data['rec_areacode'] ?? null;
                            
                            // Filter only valid records
                            $validRecords = $records->filter(function ($record) {
                                return $record->is_sku_valid && $record->upload_status !== 'sent';
                            });
                            
                            if ($validRecords->isEmpty()) {
                                \Filament\Notifications\Notification::make()
                                    ->title('⚠️ Tidak ada SO valid')
                                    ->body('Pastikan SO sudah divalidasi dan belum dikirim.')
                                    ->warning()
                                    ->send();
                                return;
                            }
                            
                            // ========== VALIDASI GANTUNGAN ==========
                            // Check gantungan per retailer untuk semua SO yang akan dikirim
                            $retailersWithGantungan = [];
                            $cleanRecords = $validRecords->filter(function ($record) use (&$retailersWithGantungan) {
                                $retailerCode = $record->retailer_code;
                                
                                // Skip jika sudah dicek retailer ini
                                if (isset($retailersWithGantungan[$retailerCode])) {
                                    return false; // Ada gantungan, skip
                                }
                                
                                $outstanding = self::getRetailerOutstanding($retailerCode);
                                if ($outstanding > 0) {
                                    $retailersWithGantungan[$retailerCode] = [
                                        'name' => $record->business_name,
                                        'outstanding' => $outstanding,
                                    ];
                                    return false; // Ada gantungan, jangan kirim
                                }
                                
                                return true; // Tidak ada gantungan, boleh kirim
                            });
                            
                            // Notifikasi retailer dengan gantungan
                            if (!empty($retailersWithGantungan)) {
                                $gantunganList = collect($retailersWithGantungan)
                                    ->take(5)
                                    ->map(fn($r, $code) => "• {$r['name']} ({$code}): Rp " . number_format($r['outstanding'], 0, ',', '.'))
                                    ->implode("\n");
                                
                                $skippedCount = $validRecords->count() - $cleanRecords->count();
                                
                                \Filament\Notifications\Notification::make()
                                    ->title('⚠️ SO dengan Gantungan Dilewati')
                                    ->body("{$skippedCount} SO dilewati karena customer memiliki hutang:\n\n{$gantunganList}")
                                    ->warning()
                                    ->persistent()
                                    ->send();
                            }
                            
                            // Jika semua SO punya gantungan
                            if ($cleanRecords->isEmpty()) {
                                \Filament\Notifications\Notification::make()
                                    ->title('❌ Tidak Ada SO yang Bisa Dikirim')
                                    ->body('Semua customer memiliki gantungan. Lunasi terlebih dahulu.')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                                return;
                            }
                            // ========================================
                            
                            // ========== VALIDASI CREDIT LIMIT ==========
                            // Group records by retailer to calculate total order value per retailer
                            $retailerOrders = $cleanRecords->groupBy('retailer_code');
                            $retailersOverLimit = [];
                            
                            $creditValidRecords = $cleanRecords->filter(function ($record) use ($retailerOrders, &$retailersOverLimit) {
                                $retailerCode = $record->retailer_code;
                                
                                // Skip if already marked as over limit
                                if (isset($retailersOverLimit[$retailerCode])) {
                                    return false;
                                }
                                
                                // Calculate total order value for this retailer (all SKUs)
                                $totalOrderValue = $retailerOrders[$retailerCode]->sum('order_amt');
                                
                                // Validate credit limit
                                $creditValidation = self::validateCreditLimit($retailerCode, $totalOrderValue);
                                
                                if (!$creditValidation['valid']) {
                                    $retailersOverLimit[$retailerCode] = [
                                        'name' => $record->business_name,
                                        'error' => $creditValidation['error'],
                                        'remaining' => $creditValidation['remaining'] ?? 0,
                                    ];
                                    return false;
                                }
                                
                                return true;
                            });
                            
                            // Notifikasi retailer dengan credit limit exceeded (WARNING ONLY - tetap kirim)
                            if (!empty($retailersOverLimit)) {
                                $overLimitList = collect($retailersOverLimit)
                                    ->take(5)
                                    ->map(fn($r, $code) => "• {$r['name']} ({$code})")
                                    ->implode("\n");
                                
                                $overLimitCount = count($retailersOverLimit);
                                
                                \Filament\Notifications\Notification::make()
                                    ->title('⚠️ Peringatan: SO dengan Credit Limit Terlampaui')
                                    ->body("{$overLimitCount} customer melebihi credit limit:\n\n{$overLimitList}\n\nSO tetap dikirim dan akan masuk antrian approval.")
                                    ->warning()
                                    ->persistent()
                                    ->send();
                                
                                // Note: Continue with ALL records - credit limit over will require approval
                            }
                            
                            // Use original cleanRecords (not filtered by credit limit)
                            // Credit limit validation is warning only, SO will require approval
                            // ============================================
                            
                            // ========== VALIDASI DUPLICATE SO (SUDAH DI RCM) ==========
                            $existingSoInRcm = self::getExistingSoNumbersInRcm();
                            $duplicateSoNumbers = [];
                            
                            $noDuplicateRecords = $cleanRecords->filter(function ($record) use ($existingSoInRcm, &$duplicateSoNumbers) {
                                $soNumber = $record->so_number;
                                
                                if (in_array($soNumber, $existingSoInRcm)) {
                                    if (!in_array($soNumber, $duplicateSoNumbers)) {
                                        $duplicateSoNumbers[] = $soNumber;
                                    }
                                    return false; // Sudah ada di RCM, skip
                                }
                                
                                return true;
                            });
                            
                            // Notifikasi SO yang sudah ada di RCM
                            if (!empty($duplicateSoNumbers)) {
                                $duplicateList = collect($duplicateSoNumbers)
                                    ->take(5)
                                    ->map(fn($so) => "• {$so}")
                                    ->implode("\n");
                                
                                $skippedDuplicateCount = $cleanRecords->count() - $noDuplicateRecords->count();
                                $totalDuplicates = count($duplicateSoNumbers);
                                
                                \Filament\Notifications\Notification::make()
                                    ->title('⚠️ SO Sudah Ada di RCM Dilewati')
                                    ->body("{$skippedDuplicateCount} SO dilewati karena sudah ada di RCM:\n\n{$duplicateList}" . ($totalDuplicates > 5 ? "\n... +" . ($totalDuplicates - 5) . " lainnya" : ""))
                                    ->warning()
                                    ->persistent()
                                    ->send();
                            }
                            
                            // Jika semua SO sudah duplicate
                            if ($noDuplicateRecords->isEmpty()) {
                                \Filament\Notifications\Notification::make()
                                    ->title('❌ Tidak Ada SO yang Bisa Dikirim')
                                    ->body('Semua SO sudah pernah dikirim ke RCM.')
                                    ->danger()
                                    ->persistent()
                                    ->send();
                                return;
                            }
                            
                            // Update cleanRecords to exclude duplicates
                            $cleanRecords = $noDuplicateRecords;
                            // ========================================================
                            
                            // Notifikasi mulai proses
                            \Filament\Notifications\Notification::make()
                                ->title('🔄 Memproses...')
                                ->body("Mengirim {$cleanRecords->count()} record ke RCM...")
                                ->info()
                                ->send();
                            
                            /** @var \App\Services\SoSyncService $service */
                            $service = app(\App\Services\SoSyncService::class);
                            $result = $service->syncMultiple($cleanRecords->pluck('id')->toArray(), $forcedAreaCode);
                            
                            // ========== DUAL-PATH: Send to Invoice Path ==========
                            /** @var \App\Services\SoInvoiceService $invoiceService */
                            $invoiceService = app(\App\Services\SoInvoiceService::class);
                            // Deduplicate SO numbers (satu SO bisa punya multiple rows/SKU)
                            $uniqueSoNumbers = $cleanRecords->pluck('so_number')->unique()->values()->toArray();
                            $invoiceResults = $invoiceService->batchProcessToInvoice($uniqueSoNumbers);
                            // ====================================================
                            
                            // Notifikasi hasil detail
                            $successCount = $result['success'] ?? 0;
                            $failedCount = $result['failed'] ?? 0;
                            $headsCreated = $result['heads_created'] ?? 0;
                            $detailsCreated = $result['details_created'] ?? 0;
                            $productsCreated = $result['products_created'] ?? 0;
                            $invoiceSuccess = count($invoiceResults['success'] ?? []);
                            $invoiceFailed = count($invoiceResults['failed'] ?? []);
                            
                            if ($failedCount > 0 && !empty($result['errors'])) {
                                $errorList = collect($result['errors'])->take(3)->map(fn($e) => "• {$e['so_number']}: {$e['error']}")->implode("\n");
                                \Filament\Notifications\Notification::make()
                                    ->title('❌ Beberapa SO Gagal')
                                    ->body("Gagal: {$failedCount}\n\n{$errorList}")
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                            
                            // Notifikasi untuk Invoice yang gagal
                            if ($invoiceFailed > 0 && !empty($invoiceResults['failed'])) {
                                $invoiceErrorList = collect($invoiceResults['failed'])->take(3)->map(fn($e) => "• {$e['so_number']}: {$e['error']}")->implode("\n");
                                \Filament\Notifications\Notification::make()
                                    ->title('⚠️ Beberapa Invoice Gagal Dibuat')
                                    ->body("Gagal membuat invoice: {$invoiceFailed}\n\n{$invoiceErrorList}")
                                    ->warning()
                                    ->persistent()
                                    ->send();
                            }
                            
                            // Notifikasi untuk Invoice yang berhasil
                            if ($invoiceSuccess > 0 && !empty($invoiceResults['success'])) {
                                $invoiceSuccessList = collect($invoiceResults['success'])
                                    ->take(5)
                                    ->map(fn($e) => "• {$e['so_number']} → {$e['order_code_h']}")
                                    ->implode("\n");
                                    
                                \Filament\Notifications\Notification::make()
                                    ->title('📄 Invoice Berhasil Dibuat')
                                    ->body("Berhasil membuat {$invoiceSuccess} invoice:\n\n{$invoiceSuccessList}" . ($invoiceSuccess > 5 ? "\n\n...dan " . ($invoiceSuccess - 5) . " invoice lainnya" : ""))
                                    ->success()
                                    ->persistent()
                                    ->send();
                            }
                            
                            if ($successCount > 0) {
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Kirim ke RCM Berhasil (Dual-Path)')
                                    ->body("ORDERTAKE - HEAD: {$headsCreated} | DETAIL: {$detailsCreated} | PRODUCT: {$productsCreated}\nINVOICE - Sukses: {$invoiceSuccess}, Gagal: {$invoiceFailed}\n\nTotal Records Sukses: {$successCount}")
                                    ->success()
                                    ->send();
                            }
                        }),
                    
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
