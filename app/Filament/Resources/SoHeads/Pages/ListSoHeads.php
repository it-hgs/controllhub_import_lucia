<?php

namespace App\Filament\Resources\SoHeads\Pages;

use App\Filament\Imports\SoHeadImporter;
use App\Filament\Resources\SoHeads\SoHeadResource;
use App\Filament\Resources\SoHeads\Widgets\SoHeadImportProgressWidget;
use App\Models\SoHead;
use Filament\Actions\CreateAction;
use Filament\Actions\ImportAction;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Support\Enums\Width;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;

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
                \Illuminate\Support\Facades\Log::error('getRetailersWithGantungan failed: ' . $e->getMessage());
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
     * Count SO records that are "clean" (bersih)
     * Clean = no gantungan + retailer valid + business name valid + SKU valid
     */
    protected function countCleanSo(): int
    {
        $userId = Auth::id();
        $retailersWithGantungan = $this->getRetailersWithGantungan();
        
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
        
        return $query->count();
    }

    public function getTabs(): array
    {
        $userId = Auth::id();
        $retailersWithGantungan = $this->getRetailersWithGantungan();
        
        return [
            'all' => Tab::make('Semua')
                ->badge(SoHead::where('user_id', $userId)
                    ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
                    ->count())
                ->badgeColor('gray'),
            
            'bersih' => Tab::make('Bersih')
                ->modifyQueryUsing(function (Builder $query) use ($retailersWithGantungan) {
                    $query->where('is_retailer_valid', true)
                          ->where('is_business_name_valid', true)
                          ->where('is_sku_valid', true);
                    
                    if (!empty($retailersWithGantungan)) {
                        $query->whereNotIn('retailer_code', $retailersWithGantungan);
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
                
            'special' => Tab::make('Special')
                ->modifyQueryUsing(fn (Builder $query) => $query->where('is_special_retailer', true))
                ->badge(SoHead::where('user_id', $userId)
                    ->where('is_special_retailer', true)
                    ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
                    ->count())
                ->badgeColor('success'),
                
            'regular' => Tab::make('Regular')
                ->modifyQueryUsing(fn (Builder $query) => $query->where(function ($q) {
                    $q->where('is_special_retailer', false)
                      ->orWhereNull('is_special_retailer');
                }))
                ->badge(SoHead::where('user_id', $userId)
                    ->where(fn ($q) => $q->where('is_special_retailer', false)->orWhereNull('is_special_retailer'))
                    ->where(fn ($q) => $q->whereNull('upload_status')->orWhere('upload_status', '!=', 'sent'))
                    ->count())
                ->badgeColor('gray'),
                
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
                ->badgeColor('danger'),
        ];
    }
}
