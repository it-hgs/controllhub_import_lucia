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


class SoHeadsTable
{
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
     * Get credit limit data with caching
     */
    public static function getCachedCreditLimitData(string $retailerCode): array
    {
        $cacheKey = "so_credit_limit_{$retailerCode}";
        
        return Cache::remember($cacheKey, self::CACHE_TTL, function () use ($retailerCode) {
            try {
                $credit = DB::connection('sqlsrv_tgu')
                    ->table('retailer_company_principal')
                    ->where('retailer_code_com', $retailerCode)
                    ->where('active', 'TRUE')
                    ->select([
                        DB::raw('CAST(ISNULL(credit_limit, 0) AS DECIMAL(18,2)) as credit_limit'),
                        'to_be_credit_checked',
                        'credit_terms',
                    ])
                    ->first();
                
                return [
                    'credit_limit' => (float) ($credit->credit_limit ?? 0),
                    'to_be_credit_checked' => ($credit->to_be_credit_checked ?? 'FALSE') === 'TRUE',
                    'credit_terms' => $credit->credit_terms ?? '',
                ];
            } catch (\Throwable $e) {
                return [
                    'credit_limit' => 0,
                    'to_be_credit_checked' => false,
                    'credit_terms' => '',
                ];
            }
        });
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
                      ->orWhere('upload_status', '!=', 'sent');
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
                        
                        // Get credit limit from master retailer (tgu_ms_retailer)
                        try {
                            $retailer = DB::connection('sqlsrv_tgu')
                                ->table('tgu_ms_retailer')
                                ->where('code', $record->retailer_code)
                                ->select('credit_limit')
                                ->first();
                            
                            $creditLimit = (float) ($retailer->credit_limit ?? 0);
                        } catch (\Throwable $e) {
                            $creditLimit = 0;
                        }
                        
                        // Determine status
                        $percentage = $creditLimit > 0 ? ($totalAmount / $creditLimit) * 100 : 0;
                        
                        if ($totalAmount > $creditLimit && $creditLimit > 0) {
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


                TextColumn::make('stock_heinz')
                    ->label('Heinz')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Heinz: {$state}")
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('stock_heinz_project')
                    ->label('Heinz Project')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Heinz Project: {$state}")
                    ->toggleable(isToggledHiddenByDefault: false),

                TextColumn::make('stock_multi')
                    ->label('Multi')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Multi: {$state}")
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('stock_trading')
                    ->label('Trading')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Trading: {$state}")
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('stock_dai')
                    ->label('DAI')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok DAI: {$state}")
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('stock_japfa')
                    ->label('Japfa')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Japfa: {$state}")
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('stock_unilever')
                    ->label('Unilever')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Unilever: {$state}")
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('stock_gain_yum')
                    ->label('Gain Yum')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Gain Yum: {$state}")
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('stock_bukamart')
                    ->label('BukaMart')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok BukaMart: {$state}")
                    ->toggleable(isToggledHiddenByDefault: true),

                TextColumn::make('stock_mitra_bukalapak')
                    ->label('Mitra Bukalapak')
                    ->numeric()
                    ->badge()
                    ->sortable()
                    ->color(function ($state, $record) {
                        if ($state === null) return 'gray';
                        if ($state <= 0) return 'danger';
                        if ($record->order_quantity && $state < $record->order_quantity) return 'warning';
                        return 'success';
                    })
                    ->tooltip(fn($state) => $state === null ? 'Belum divalidasi' : "Stok Mitra Bukalapak: {$state}")
                    ->toggleable(isToggledHiddenByDefault: true),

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
                    ->placeholder('-')
                    ->sortable()
                    ->searchable(),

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
                        'Credit Checked' => 'Credit Checked',
                        'Pending' => 'Pending',
                        'Cancelled' => 'Cancelled',
                    ]),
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

                Action::make('validateRetailer')
                    ->label('Validasi Retailer')
                    ->icon('heroicon-o-shield-check')
                    ->color('info')
                    ->requiresConfirmation()
                    ->modalHeading('Validasi Retailer Code?')
                    ->modalDescription('Proses ini akan mengecek retailer_code, business_name, dan status Special Retail ke database SQL Server.')
                    ->modalSubmitActionLabel('Ya, Validasi Sekarang')
                    ->action(function (\Livewire\Component $livewire) {
                        $userId = Auth::id();

                        // Ambil semua SO yang pending milik user ini
                        $pending = \App\Models\SoHead::where('user_id', $userId)
                            ->where('upload_status', 'pending')
                            ->get();

                        if ($pending->isEmpty()) {
                            Notification::make()
                                ->title('Tidak ada SO pending')
                                ->warning()
                                ->send();
                            return;
                        }

                        $errors = [
                            'retailer' => [],
                            'business_name' => [],
                        ];
                        
                        $specialRetailerCount = 0;
                        $specialRetailerCodes = [];

                        // Get unique retailer codes
                        $retailerCodes = $pending->pluck('retailer_code')->unique()->filter();

                        try {
                            $rcmRetailers = \App\Models\SqlServer\Retailer::whereIn('code', $retailerCodes)
                                ->get()
                                ->keyBy('code');
                        } catch (\Throwable $e) {
                            Notification::make()
                                ->title('Gagal connect ke SQL Server')
                                ->body($e->getMessage())
                                ->danger()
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
                        
                        $summaryText = empty($summaryParts) ? 'Semua data valid.' : implode(' | ', $summaryParts);
                        
                        Notification::make()
                            ->title($hasErrors ? 'Validasi Selesai dengan Isu' : 'Validasi Sukses')
                            ->body($summaryText)
                            ->status($hasErrors ? 'warning' : 'success')
                            ->send();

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
                            Notification::make()
                                ->title('Tidak ada SO pending')
                                ->warning()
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

                                // Daftar semua unit bisnis yang aktif
                                $unitBisnisList = \App\Models\SoHead::UNIT_BISNIS_LIST;
                                $unitBisnisColumnMap = \App\Models\SoHead::UNIT_BISNIS_COLUMN_MAP;
                                
                                // Query stock dari temp_stock_sku - ambil HANYA record terbaru per SKU per bisnis
                                $stockDataByUnitBisnis = [];
                                foreach ($unitBisnisList as $ubKey => $ubLabel) {
                                    // Escape bisnis name for SQL
                                    $ubKeyEscaped = str_replace("'", "''", $ubKey);
                                    
                                    $sql = "
                                        SELECT 
                                            sku_order as ms_product_business_order_code,
                                            stock_akhir as total_stock
                                        FROM (
                                            SELECT 
                                                sku_order,
                                                stock_akhir,
                                                ROW_NUMBER() OVER (
                                                    PARTITION BY sku_order, areacode
                                                    ORDER BY created_at DESC
                                                ) AS RN
                                            FROM temp_stock_sku WITH (NOLOCK)
                                            WHERE sku_order IN ({$skuList})
                                              AND areacode = '{$areaCode}'
                                              AND UPPER(LTRIM(RTRIM(bisnis))) = '{$ubKeyEscaped}'
                                        ) sub
                                        WHERE sub.RN = 1
                                    ";
                                    $stockDataByUnitBisnis[$ubKey] = collect(\Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                                        ->select($sql))
                                        ->keyBy(fn($item) => strtolower(trim($item->ms_product_business_order_code)));
                                }

                                // GROUP BY SO NUMBER - untuk menentukan unit bisnis per SO
                                $recordsBySoNumber = $soRecords->groupBy('so_number');
                                
                                // Priority order untuk menentukan unit bisnis terbaik
                                $priorityOrder = ['HEINZ PROJECT', 'HEINZ', 'MULTI', 'TRADING', 'DAI', 'JAPFA', 'UNILEVER', 'GAIN YUM', 'BUKAMART', 'MITRA BUKALAPAK'];
                                
                                foreach ($recordsBySoNumber as $soNumber => $soRows) {
                                    // First pass: collect stock data for all SKUs in this SO
                                    $skuStockData = [];
                                    $soUnitBisnisWithStock = [];
                                    
                                    foreach ($soRows as $so) {
                                        $sku = strtolower(trim($so->principal_stock_keeping_unit ?? ''));
                                        if (empty($sku)) continue;
                                        
                                        $stockPerUb = [];
                                        foreach ($unitBisnisList as $ubKey => $ubLabel) {
                                            $stockRecord = $stockDataByUnitBisnis[$ubKey]->get($sku);
                                            $stockValue = $stockRecord ? (int) $stockRecord->total_stock : 0;
                                            $stockPerUb[$ubKey] = $stockValue;
                                            
                                            // Track which unit bisnis has stock for this SO
                                            if ($stockValue > 0 && !in_array($ubKey, $soUnitBisnisWithStock)) {
                                                $soUnitBisnisWithStock[] = $ubKey;
                                            }
                                        }
                                        
                                        $skuStockData[$so->id] = $stockPerUb;
                                    }
                                    
                                    // Tentukan unit bisnis terbaik untuk seluruh SO berdasarkan priority
                                    $soUnitBisnis = null;
                                    foreach ($priorityOrder as $ubKey) {
                                        if (in_array($ubKey, $soUnitBisnisWithStock)) {
                                            $soUnitBisnis = $unitBisnisList[$ubKey] ?? $ubKey;
                                            $soUnitBisnisKey = $ubKey;
                                            break;
                                        }
                                    }
                                    
                                    // Fallback jika tidak ada stock sama sekali
                                    if ($soUnitBisnis === null) {
                                        $soUnitBisnis = 'Heinz';
                                        $soUnitBisnisKey = 'HEINZ';
                                    }
                                    
                                    // Second pass: update each record
                                    foreach ($soRows as $so) {
                                        $sku = strtolower(trim($so->principal_stock_keeping_unit ?? ''));
                                        
                                        if (empty($sku)) {
                                            $nullStocks = [];
                                            foreach ($unitBisnisColumnMap as $col) {
                                                $nullStocks[$col] = null;
                                            }
                                            $so->update(array_merge([
                                                'is_sku_valid' => null, 
                                                'available_stock' => null,
                                                'stock_by_unit_bisnis' => null,
                                            ], $nullStocks));
                                            continue;
                                        }
                                        
                                        $stockPerUb = $skuStockData[$so->id] ?? [];
                                        
                                        // Hitung total stock dari SEMUA unit bisnis
                                        $totalStock = array_sum($stockPerUb);
                                        $isValid = $totalStock > 0;
                                        
                                        // Available stock = TOTAL dari semua unit bisnis
                                        $availableStock = $totalStock;
                                        
                                        // Build update array dengan semua kolom stock
                                        $updates = [
                                            'is_sku_valid' => $isValid,
                                            'available_stock' => $availableStock,
                                            'preferred_unit_bisnis' => $soUnitBisnis,
                                            'stock_by_unit_bisnis' => $stockPerUb,
                                        ];
                                        
                                        // Update kolom stock individual
                                        foreach ($unitBisnisColumnMap as $ubKey => $column) {
                                            $updates[$column] = $stockPerUb[$ubKey] ?? 0;
                                        }

                                        if (!$isValid) {
                                            $errors[] = $so->principal_stock_keeping_unit;
                                            $msgAppend = " SKU {$so->principal_stock_keeping_unit} tidak tersedia di stok area {$areaCode}.";
                                            $updates['upload_message'] = trim(($so->upload_message ?? '') . $msgAppend);
                                        }

                                        $so->update($updates);
                                    }
                                }

                            } catch (\Throwable $e) {
                                Notification::make()
                                    ->title('Gagal connect ke SQL Server')
                                    ->body($e->getMessage())
                                    ->danger()
                                    ->send();
                                return;
                            }
                        } // end foreach area
            
                        // Show notifications
                        $currentUser = \Illuminate\Support\Facades\Auth::user();

                        if (!empty($noAreaErrors)) {
                            $count = count(array_unique($noAreaErrors));
                            Notification::make()
                                ->title("⚠️ SO Tanpa Area ({$count})")
                                ->body('Beberapa SO tidak memiliki area. Pilih area saat import untuk validasi stok.')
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

                            Notification::make()
                                ->title("❌ SKU Tidak Valid ({$count})")
                                ->body("SKU tidak ditemukan atau stok habis di gudang:\n{$list}")
                                ->danger()
                                ->persistent()
                                ->sendToDatabase($currentUser);

                            Notification::make()
                                ->title('Validasi SKU Selesai dengan Isu')
                                ->body('Cek notifikasi untuk detail kesalahan.')
                                ->warning()
                                ->send();
                        } else if (empty($noAreaErrors)) {
                            Notification::make()
                                ->title('Validasi SKU Sukses')
                                ->body('Semua SKU memiliki stok tersedia!')
                                ->success()
                                ->sendToDatabase($currentUser);

                            Notification::make()
                                ->title('Validasi SKU Sukses')
                                ->body('Semua SKU valid dan memiliki stok.')
                                ->success()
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
                            
                            /** @var \App\Services\SoSyncService $service */
                            $service = app(\App\Services\SoSyncService::class);
                            $result = $service->syncMultiple($pendingSO->pluck('id')->toArray(), $forcedAreaCode);
                            
                            Notification::make()
                                ->title('Kirim Semua Selesai')
                                ->body("Berhasil: {$result['success']}, Gagal: {$result['failed']}")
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
                            Notification::make()
                                ->title('❌ Tidak Dapat Mengirim SO')
                                ->body("Customer {$record->business_name} ({$retailerCode}) memiliki GANTUNGAN sebesar:\n\nRp " . number_format($outstanding, 0, ',', '.') . "\n\nLunasi terlebih dahulu sebelum mengirim SO baru.")
                                ->danger()
                                ->persistent()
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
                            Notification::make()
                                ->title('❌ Credit Limit Terlampaui')
                                ->body("Customer {$record->business_name} ({$retailerCode}):\n\n{$creditValidation['error']}\n\nSO tidak dapat dikirim. Hubungi finance untuk menaikkan limit atau lunasi invoice yang ada.")
                                ->danger()
                                ->persistent()
                                ->send();
                            return;
                        }
                        // ======================================================
                        
                        // ========== VALIDASI MINIMUM ORDER ==========
                        if ($totalOrderValue < 55000) {
                            Notification::make()
                                ->title('❌ Nilai Order Tidak Mencukupi')
                                ->body("SO {$record->so_number}:\n\nNilai order Rp " . number_format($totalOrderValue, 0, ',', '.') . "\n\nMinimal order adalah Rp 55.000")
                                ->danger()
                                ->persistent()
                                ->send();
                            return;
                        }
                        // ============================================
                        
                        // Notifikasi mulai proses
                        Notification::make()
                            ->title('🔄 Memproses...')
                            ->body("Mengirim SO {$record->so_number} ke RCM...")
                            ->info()
                            ->send();
                        
                        /** @var \App\Services\SoSyncService $service */
                        $service = app(\App\Services\SoSyncService::class);
                        $result = $service->syncToRcm($record, false, $forcedAreaCode);
                        
                        if ($result['success']) {
                            Notification::make()
                                ->title('✅ Berhasil Dikirim ke RCM')
                                ->body("SO: {$record->so_number}\nOrder Code: {$result['order_code_h']}\nArea: {$forcedAreaCode}")
                                ->success()
                                ->send();
                        } else {
                            Notification::make()
                                ->title('❌ Gagal Mengirim ke RCM')
                                ->body("SO: {$record->so_number}\nError: {$result['error']}")
                                ->danger()
                                ->persistent()
                                ->send();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    // =====================================================
                    // BULK ACTION: VALIDASI STOCK YANG DIPILIH
                    // =====================================================
                    \Filament\Actions\BulkAction::make('validateSelectedStock')
                        ->label('🔍 Validasi Stock')
                        ->icon('heroicon-o-cube')
                        ->color('info')
                        ->requiresConfirmation()
                        ->modalHeading('Validasi Stock SO yang Dipilih')
                        ->modalDescription('Sistem akan mengecek ketersediaan stok untuk semua unit bisnis pada SO yang dipilih.')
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
                            $areaRackMapping = config('warehouse.area_rack_prefix', []);
                            $unitBisnisList = \App\Models\SoHead::UNIT_BISNIS_LIST;
                            $unitBisnisColumnMap = \App\Models\SoHead::UNIT_BISNIS_COLUMN_MAP;
                            $priorityOrder = ['HEINZ PROJECT', 'HEINZ', 'MULTI', 'TRADING', 'DAI', 'JAPFA', 'UNILEVER', 'GAIN YUM', 'BUKAMART', 'MITRA BUKALAPAK'];

                            // Group by area
                            $groupedByArea = $records->groupBy('rec_areacode');

                            foreach ($groupedByArea as $areaCode => $soRecords) {
                                if (empty($areaCode)) {
                                    foreach ($soRecords as $so) {
                                        $nullStocks = [];
                                        foreach ($unitBisnisColumnMap as $col) {
                                            $nullStocks[$col] = null;
                                        }
                                        $so->update(array_merge([
                                            'is_sku_valid' => null,
                                            'available_stock' => null,
                                            'stock_by_unit_bisnis' => null,
                                        ], $nullStocks));
                                        $noAreaErrors[] = $so->so_number;
                                    }
                                    continue;
                                }

                                $rackPrefixes = $areaRackMapping[$areaCode] ?? [];
                                if (empty($rackPrefixes)) {
                                    foreach ($soRecords as $so) {
                                        $so->update([
                                            'is_sku_valid' => null,
                                            'available_stock' => null,
                                            'upload_message' => trim(($so->upload_message ?? '') . " Area {$areaCode} tidak memiliki mapping rak."),
                                        ]);
                                    }
                                    continue;
                                }

                                $skuCodes = $soRecords->pluck('principal_stock_keeping_unit')->unique()->filter();
                                if ($skuCodes->isEmpty()) continue;

                                try {
                                    $rackConditions = collect($rackPrefixes)
                                        ->map(fn($prefix) => "rack.ms_rack_code LIKE '" . str_replace("'", "''", $prefix) . "%'")
                                        ->implode(' OR ');
                                    $skuList = $skuCodes->map(fn($v) => "'" . str_replace("'", "''", $v) . "'")->implode(',');

                                    $baseQuery = "
                                        SELECT 
                                            sub.ms_product_business_order_code,
                                            SUM(sub.Stock_akhir) as total_stock
                                        FROM (
                                            SELECT
                                                rack.ms_product_business_code,
                                                rack.ms_product_business_order_code,
                                                rack.ms_rack_code,
                                                rack.Stock_akhir,
                                                ROW_NUMBER() OVER (
                                                    PARTITION BY rack.ms_product_business_code, rack.ms_product_business_order_code, rack.ms_rack_code
                                                    ORDER BY rack.rec_dateupdate DESC
                                                ) AS RN
                                            FROM TGU_tr_inv_main_mutasi_rack rack
                                            INNER JOIN tgu_ms_rack_internal ri 
                                                ON rack.ms_rack_code = ri.rack_internal_code
                                            WHERE rack.ms_rack_code != 'Transit'
                                              AND ({$rackConditions})
                                              AND rack.ms_product_business_order_code IN ({$skuList})
                                              AND rack.rec_areacode = '{$areaCode}'
                                              AND UPPER(rack.unit_bisnis) = :unitBisnis
                                              AND ri.rack_active != 0
                                              AND ri.rack_branch = '{$areaCode}'
                                        ) sub
                                        WHERE sub.RN = 1 AND sub.Stock_akhir > 0
                                        GROUP BY sub.ms_product_business_order_code
                                    ";

                                    $stockDataByUnitBisnis = [];
                                    foreach ($unitBisnisList as $ubKey => $ubLabel) {
                                        $sql = str_replace(':unitBisnis', "'" . $ubKey . "'", $baseQuery);
                                        $stockDataByUnitBisnis[$ubKey] = collect(\Illuminate\Support\Facades\DB::connection('sqlsrv_tgu')
                                            ->select($sql))
                                            ->keyBy(fn($item) => strtolower(trim($item->ms_product_business_order_code)));
                                    }

                                    $recordsBySoNumber = $soRecords->groupBy('so_number');

                                    foreach ($recordsBySoNumber as $soNumber => $soRows) {
                                        $skuStockData = [];
                                        $soUnitBisnisWithStock = [];

                                        foreach ($soRows as $so) {
                                            $sku = strtolower(trim($so->principal_stock_keeping_unit ?? ''));
                                            if (empty($sku)) continue;

                                            $stockPerUb = [];
                                            foreach ($unitBisnisList as $ubKey => $ubLabel) {
                                                $stockRecord = $stockDataByUnitBisnis[$ubKey]->get($sku);
                                                $stockValue = $stockRecord ? (int) $stockRecord->total_stock : 0;
                                                $stockPerUb[$ubKey] = $stockValue;
                                                if ($stockValue > 0 && !in_array($ubKey, $soUnitBisnisWithStock)) {
                                                    $soUnitBisnisWithStock[] = $ubKey;
                                                }
                                            }
                                            $skuStockData[$so->id] = $stockPerUb;
                                        }

                                        $soUnitBisnis = null;
                                        $soUnitBisnisKey = 'HEINZ';
                                        foreach ($priorityOrder as $ubKey) {
                                            if (in_array($ubKey, $soUnitBisnisWithStock)) {
                                                $soUnitBisnis = $unitBisnisList[$ubKey] ?? $ubKey;
                                                $soUnitBisnisKey = $ubKey;
                                                break;
                                            }
                                        }
                                        if ($soUnitBisnis === null) {
                                            $soUnitBisnis = 'Heinz';
                                        }

                                        foreach ($soRows as $so) {
                                            $sku = strtolower(trim($so->principal_stock_keeping_unit ?? ''));
                                            if (empty($sku)) {
                                                $nullStocks = [];
                                                foreach ($unitBisnisColumnMap as $col) {
                                                    $nullStocks[$col] = null;
                                                }
                                                $so->update(array_merge([
                                                    'is_sku_valid' => null,
                                                    'available_stock' => null,
                                                    'stock_by_unit_bisnis' => null,
                                                ], $nullStocks));
                                                continue;
                                            }

                                            $stockPerUb = $skuStockData[$so->id] ?? [];
                                            
                                            // Hitung total stock dari SEMUA unit bisnis
                                            $totalStock = array_sum($stockPerUb);
                                            $isValid = $totalStock > 0;
                                            
                                            // Available stock = TOTAL dari semua unit bisnis
                                            $availableStock = $totalStock;

                                            $updates = [
                                                'is_sku_valid' => $isValid,
                                                'available_stock' => $availableStock,
                                                'preferred_unit_bisnis' => $soUnitBisnis,
                                                'stock_by_unit_bisnis' => $stockPerUb,
                                            ];

                                            foreach ($unitBisnisColumnMap as $ubKey => $column) {
                                                $updates[$column] = $stockPerUb[$ubKey] ?? 0;
                                            }

                                            if (!$isValid) {
                                                $errors[] = $so->principal_stock_keeping_unit;
                                                $updates['upload_message'] = trim(($so->upload_message ?? '') . " SKU {$so->principal_stock_keeping_unit} tidak tersedia di stok area {$areaCode}.");
                                            }

                                            $so->update($updates);
                                        }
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
                            $currentUser = \Illuminate\Support\Facades\Auth::user();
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
                                    ->body("{$totalRecords} SO telah divalidasi. Semua SKU memiliki stok!")
                                    ->success()
                                    ->send();
                            }
                        }),

                    // =====================================================
                    // BULK ACTIONS: SET UNIT BISNIS (dalam dropdown)
                    // =====================================================
                    \Filament\Actions\BulkActionGroup::make([
                        \Filament\Actions\BulkAction::make('set_heinz_project')
                            ->label('Heinz Project')
                            ->icon('heroicon-o-building-office')
                            ->color('success')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke Heinz Project')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Heinz Project.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Heinz Project']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke Heinz Project')
                                    ->success()
                                    ->send();
                            }),
                        
                        \Filament\Actions\BulkAction::make('set_heinz')
                            ->label('Heinz')
                            ->icon('heroicon-o-building-storefront')
                            ->color('warning')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke Heinz')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Heinz.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Heinz']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke Heinz')
                                    ->success()
                                    ->send();
                            }),

                        \Filament\Actions\BulkAction::make('set_multi')
                            ->label('Multi')
                            ->icon('heroicon-o-squares-2x2')
                            ->color('primary')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke Multi')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Multi.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Multi']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke Multi')
                                    ->success()
                                    ->send();
                            }),

                        \Filament\Actions\BulkAction::make('set_trading')
                            ->label('Trading')
                            ->icon('heroicon-o-arrows-right-left')
                            ->color('info')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke Trading')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Trading.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Trading']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke Trading')
                                    ->success()
                                    ->send();
                            }),

                        \Filament\Actions\BulkAction::make('set_dai')
                            ->label('DAI')
                            ->icon('heroicon-o-fire')
                            ->color('danger')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke DAI')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis DAI.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'DAI']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke DAI')
                                    ->success()
                                    ->send();
                            }),

                        \Filament\Actions\BulkAction::make('set_japfa')
                            ->label('Japfa')
                            ->icon('heroicon-o-sparkles')
                            ->color('warning')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke Japfa')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Japfa.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Japfa']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke Japfa')
                                    ->success()
                                    ->send();
                            }),

                        \Filament\Actions\BulkAction::make('set_unilever')
                            ->label('Unilever')
                            ->icon('heroicon-o-globe-alt')
                            ->color('success')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke Unilever')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Unilever.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Unilever']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke Unilever')
                                    ->success()
                                    ->send();
                            }),

                        \Filament\Actions\BulkAction::make('set_gain_yum')
                            ->label('Gain Yum')
                            ->icon('heroicon-o-cake')
                            ->color('info')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke Gain Yum')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Gain Yum.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Gain Yum']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke Gain Yum')
                                    ->success()
                                    ->send();
                            }),

                        \Filament\Actions\BulkAction::make('set_bukamart')
                            ->label('BukaMart')
                            ->icon('heroicon-o-shopping-bag')
                            ->color('primary')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke BukaMart')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis BukaMart.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'BukaMart']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke BukaMart')
                                    ->success()
                                    ->send();
                            }),

                        \Filament\Actions\BulkAction::make('set_mitra_bukalapak')
                            ->label('Mitra Bukalapak')
                            ->icon('heroicon-o-user-group')
                            ->color('gray')
                            ->requiresConfirmation()
                            ->modalHeading('Set Unit Bisnis ke Mitra Bukalapak')
                            ->modalDescription('SO yang dipilih akan menggunakan stok dari unit bisnis Mitra Bukalapak.')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => 'Mitra Bukalapak']));
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Unit Bisnis Diubah')
                                    ->body(count($records) . ' SO telah diset ke Mitra Bukalapak')
                                    ->success()
                                    ->send();
                            }),
                        
                        \Filament\Actions\BulkAction::make('reset_unit_bisnis')
                            ->label('Reset ke Default')
                            ->icon('heroicon-o-arrow-path')
                            ->color('gray')
                            ->requiresConfirmation()
                            ->modalHeading('Reset Unit Bisnis')
                            ->modalDescription('Unit bisnis akan di-reset ke default (null).')
                            ->action(function (\Illuminate\Support\Collection $records) {
                                $records->each(fn($record) => $record->update(['preferred_unit_bisnis' => null]));
                                \Filament\Notifications\Notification::make()
                                    ->title('🔄 Unit Bisnis Direset')
                                    ->body(count($records) . ' SO telah dikembalikan ke default')
                                    ->info()
                                    ->send();
                            }),
                    ])
                        ->label('📦 Set Unit Bisnis')
                        ->icon('heroicon-o-building-office-2')
                        ->color('primary'),
                    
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
                            
                            // Notifikasi mulai proses
                            \Filament\Notifications\Notification::make()
                                ->title('🔄 Memproses...')
                                ->body("Mengirim {$cleanRecords->count()} record ke RCM...")
                                ->info()
                                ->send();
                            
                            /** @var \App\Services\SoSyncService $service */
                            $service = app(\App\Services\SoSyncService::class);
                            $result = $service->syncMultiple($cleanRecords->pluck('id')->toArray(), $forcedAreaCode);
                            
                            // Notifikasi hasil detail
                            $successCount = $result['success'] ?? 0;
                            $failedCount = $result['failed'] ?? 0;
                            $headsCreated = $result['heads_created'] ?? 0;
                            $detailsCreated = $result['details_created'] ?? 0;
                            $productsCreated = $result['products_created'] ?? 0;
                            
                            if ($failedCount > 0 && !empty($result['errors'])) {
                                $errorList = collect($result['errors'])->take(3)->map(fn($e) => "• {$e['so_number']}: {$e['error']}")->implode("\n");
                                \Filament\Notifications\Notification::make()
                                    ->title('❌ Beberapa SO Gagal')
                                    ->body("Gagal: {$failedCount}\n\n{$errorList}")
                                    ->danger()
                                    ->persistent()
                                    ->send();
                            }
                            
                            if ($successCount > 0) {
                                \Filament\Notifications\Notification::make()
                                    ->title('✅ Kirim ke RCM Berhasil')
                                    ->body("HEAD: {$headsCreated} | DETAIL: {$detailsCreated} | PRODUCT: {$productsCreated}\n\nTotal Records Sukses: {$successCount}")
                                    ->success()
                                    ->send();
                            }
                        }),
                    
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
