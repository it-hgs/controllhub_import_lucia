<?php

namespace App\Filament\Resources\SoHeads\Pages;

use App\Filament\Imports\SoHeadImporter;
use App\Filament\Resources\SoHeads\SoHeadResource;
use App\Filament\Resources\SoHeads\Widgets\SoHeadImportProgressWidget;
use App\Models\SoHead;
use App\Models\SqlServer\OrdertakeSalesH;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ListSoHeads extends ListRecords
{
    protected static string $resource = SoHeadResource::class;
    protected Width|string|null $maxContentWidth = Width::Full;

    protected function getHeaderActions(): array
    {
        return [
            
            // CreateAction::make(),
        ];
    }

    protected function getHeaderWidgets(): array
    {
        return [
            SoHeadImportProgressWidget::class,
        ];
    }
    
    /**
     * Get list of retailer codes with outstanding debt (gantungan)
     * Logic: Invoice ada di h_import tapi tidak ada di driver (filter >= 2022)
     * 
     * @param string|null $branchCode Optional branch code to filter by
     * @return array
     */
    protected function getRetailersWithGantungan(?string $branchCode = null): array
    {
        // Cache 5 menit. Gunakan query yang dioptimasi agar tidak loop N+1.
        // Cache key berbeda untuk setiap branch
        $cacheKey = 'retailers_with_gantungan_v5' . ($branchCode ? "_{$branchCode}" : '');
        
        return Cache::remember($cacheKey, 300, function () use ($branchCode) {
            try {
                // Query: Ambil retailer yang punya invoice di h_import tapi tidak ada di driver
                // SAMA dengan logic di infolist dan tabel
                // PLUS: Filter berdasarkan branch_code dari invoice
                $query = DB::connection('sqlsrv_tgu')
                    ->table('tgu_tr_invoice_h_import as h')
                    ->leftJoin('TGU_tr_invoice_d_driver as d', 'h.invoice_number', '=', 'd.inv_invoice_number')
                    ->where('h.invoice_date', '>=', '2022-01-01')
                    ->whereNull('d.inv_invoice_number'); // Tidak ada di driver = GANTUNGAN
                
                // Filter berdasarkan branch jika parameter ada
                if ($branchCode) {
                    $query->where('h.branch_code', $branchCode);
                }
                
                return $query->select('h.retailer_code')
                    ->distinct()
                    ->pluck('h.retailer_code')
                    ->filter() // Remove null values
                    ->toArray();
                    
            } catch (\Throwable $e) {
                Log::error('getRetailersWithGantungan failed: ' . $e->getMessage());
                return [];
            }
        });
    }
    
    /**
     * Get SO numbers that already exist in RCM (duplicate check)
     * @return array
     */
    protected function getExistingSoNumbersInRcm(): array
    {
        return Cache::remember('so_numbers_in_rcm_v1', 300, function () {
            try {
                return OrdertakeSalesH::where('rec_status', '1')
                    ->pluck('so_number')
                    ->filter()
                    ->toArray();
            } catch (\Throwable $e) {
                Log::error('getExistingSoNumbersInRcm failed: ' . $e->getMessage());
                return [];
            }
        });
    }
    
    /**
     * Count SO records with gantungan
     */
    protected function countSoWithGantungan(): int
    {
        $userId = Auth::id();
        $retailersWithGantungan = $this->getRetailersWithGantungan();
        
        if (empty($retailersWithGantungan)) {
            return 0;
        }
        
        return SoHead::where('user_id', $userId)
            ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
            ->whereIn('retailer_code', $retailersWithGantungan)
            ->count();
    }

    /**
     * Count SO records that are "clean" (bersih) - siap kirim
     * Clean = no gantungan + retailer valid + business name valid + SKU valid 
     *       + not duplicate in RCM + total >= 55.000
     */
    protected function countCleanSo(): int
    {
        $userId = Auth::id();
        $retailersWithGantungan = $this->getRetailersWithGantungan();
        $existingSoNumbers = $this->getExistingSoNumbersInRcm();
        
        $query = SoHead::where('user_id', $userId)
            ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
            // Must have valid retailer
            ->where('is_retailer_valid', true)
            // Must have valid business name
            ->where('is_business_name_valid', true)
            // Must have valid SKU
            ->where('is_sku_valid', true);
        
        // Must NOT have gantungan
        if (!empty($retailersWithGantungan)) {
            $query->whereNotIn('retailer_code', $retailersWithGantungan);
        }
        
        // Must NOT be duplicate in RCM
        if (!empty($existingSoNumbers)) {
            $query->whereNotIn('so_number', $existingSoNumbers);
        }
        
        // Get unique SO numbers and check minimum order (Rp 55.000 per SO)
        $cleanSoNumbers = $query->select('so_number')
            ->distinct()
            ->pluck('so_number')
            ->filter(function ($soNumber) use ($userId) {
                // Calculate total order_amt for this SO
                $totalAmt = SoHead::where('user_id', $userId)
                    ->where('so_number', $soNumber)
                    ->sum('order_amt');
                return $totalAmt >= 55000;
            });
        
        // Count unique SKU rows for clean SOs
        return SoHead::where('user_id', $userId)
            ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
            ->whereIn('so_number', $cleanSoNumbers)
            ->count();
    }
    
    /**
     * Count SO records that are duplicate (already in RCM)
     */
    protected function countDuplicateSo(): int
    {
        $userId = Auth::id();
        $existingSoNumbers = $this->getExistingSoNumbersInRcm();
        
        if (empty($existingSoNumbers)) {
            return 0;
        }
        
        return SoHead::where('user_id', $userId)
            ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
            ->whereIn('so_number', $existingSoNumbers)
            ->count();
    }
    
    /**
     * Count SO records below minimum order (< Rp 55.000 per SO)
     */
    protected function countBelowMinimumSo(): int
    {
        $userId = Auth::id();
        
        // Get all pending SO numbers with their total amounts
        $soTotals = SoHead::where('user_id', $userId)
            ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
            ->select('so_number', DB::raw('SUM(order_amt) as total_amt'))
            ->groupBy('so_number')
            ->having('total_amt', '<', 55000)
            ->pluck('so_number');
        
        if ($soTotals->isEmpty()) {
            return 0;
        }
        
        return SoHead::where('user_id', $userId)
            ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
            ->whereIn('so_number', $soTotals)
            ->count();
    }

    public function getTabs(): array
    {
        $userId = Auth::id();
        $retailersWithGantungan = $this->getRetailersWithGantungan();
        $existingSoNumbers = $this->getExistingSoNumbersInRcm();
        
        return [
            'all' => Tab::make('Semua')
                ->badge(SoHead::where('user_id', $userId)
                    ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
                    ->count())
                ->badgeColor('gray'),
            
            'bersih' => Tab::make('Bersih (Siap Kirim)')
                ->modifyQueryUsing(function (Builder $query) use ($retailersWithGantungan, $existingSoNumbers, $userId) {
                    // Valid flags
                    $query->where('is_retailer_valid', true)
                          ->where('is_business_name_valid', true)
                          ->where('is_sku_valid', true);
                    
                    // Not gantungan
                    if (!empty($retailersWithGantungan)) {
                        $query->whereNotIn('retailer_code', $retailersWithGantungan);
                    }
                    
                    // Not duplicate
                    if (!empty($existingSoNumbers)) {
                        $query->whereNotIn('so_number', $existingSoNumbers);
                    }
                    
                    // Must meet minimum order (Rp 55.000 per SO)
                    // Subquery to get SO numbers with total >= 55.000
                    $validSoNumbers = SoHead::where('user_id', $userId)
                        ->select('so_number')
                        ->groupBy('so_number')
                        ->havingRaw('SUM(order_amt) >= 55000')
                        ->pluck('so_number');
                    
                    if ($validSoNumbers->isNotEmpty()) {
                        $query->whereIn('so_number', $validSoNumbers);
                    } else {
                        $query->whereRaw('1 = 0'); // No valid SOs
                    }
                })
                ->badge($this->countCleanSo())
                ->badgeColor('success')
                ->icon('heroicon-o-check-circle'),
            
            'gantungan' => Tab::make('Gantungan')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('retailer_code', $retailersWithGantungan ?: ['']))
                ->badge($this->countSoWithGantungan())
                ->badgeColor('danger')
                ->icon('heroicon-o-exclamation-triangle'),
            
            'duplicate' => Tab::make('Duplicate (Sudah di RCM)')
                ->modifyQueryUsing(fn (Builder $query) => $query->whereIn('so_number', $existingSoNumbers ?: ['']))
                ->badge($this->countDuplicateSo())
                ->badgeColor('warning')
                ->icon('heroicon-o-document-duplicate'),
            
            'below_minimum' => Tab::make('< Rp 55rb')
                ->modifyQueryUsing(function (Builder $query) use ($userId) {
                    // Get SO numbers with total < 55.000
                    $belowMinSoNumbers = SoHead::where('user_id', $userId)
                        ->select('so_number')
                        ->groupBy('so_number')
                        ->havingRaw('SUM(order_amt) < 55000')
                        ->pluck('so_number');
                    
                    if ($belowMinSoNumbers->isNotEmpty()) {
                        $query->whereIn('so_number', $belowMinSoNumbers);
                    } else {
                        $query->whereRaw('1 = 0');
                    }
                })
                ->badge($this->countBelowMinimumSo())
                ->badgeColor('warning')
                ->icon('heroicon-o-currency-dollar'),
                
            'special' => Tab::make('Special')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_special_retailer', true))
                ->badge(SoHead::where('user_id', $userId)
                    ->where('is_special_retailer', true)
                    ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
                    ->count())
                ->badgeColor('info'),
                
            'invalid' => Tab::make('Invalid')
                ->modifyQueryUsing(fn (Builder $query) => $query->where(function ($q) {
                    $q->where('is_retailer_valid', false)
                      ->orWhere('is_business_name_valid', false)
                      ->orWhere('is_sku_valid', false);
                }))
                ->badge(SoHead::where('user_id', $userId)
                    ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
                    ->where(function ($q) {
                        $q->where('is_retailer_valid', false)
                          ->orWhere('is_business_name_valid', false)
                          ->orWhere('is_sku_valid', false);
                    })
                    ->count())
                ->badgeColor('danger')
                ->icon('heroicon-o-x-circle'),
        ];
    }
}
