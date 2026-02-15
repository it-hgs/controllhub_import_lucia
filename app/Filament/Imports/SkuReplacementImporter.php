<?php

namespace App\Filament\Imports;

use App\Models\SkuReplacement;
use App\Models\SqlServer\ProductBusiness;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

class SkuReplacementImporter extends Importer
{
    protected static ?string $model = SkuReplacement::class;

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('old_sku')
                ->label('SKU Lama')
                ->requiredMapping()
                ->rules(['required', 'string'])
                ->guess(['principal_stock_keeping_unit_old', 'sku_old', 'sku_lama', 'old_sku', 'sku lama', 'SKU Old'])
                ->example('100089'),
            
            ImportColumn::make('new_sku')
                ->label('SKU Baru (Opsional)')
                ->rules(['nullable', 'string'])
                ->guess(['principal_stock_keeping_unit_new', 'sku_new', 'sku_baru', 'new_sku', 'sku baru', 'SKU New'])
                ->example('100212'),
            
            ImportColumn::make('business')
                ->label('Unit Bisnis')
                ->rules(['nullable', 'string', 'in:Heinz,Kraft,ABC,Gain Yum'])
                ->guess(['business', 'unit_bisnis', 'unit bisnis', 'bisnis'])
                ->example('Heinz'),
            
            ImportColumn::make('reason')
                ->label('Alasan Penggantian')
                ->rules(['nullable', 'string'])
                ->guess(['reason', 'alasan', 'alasan_penggantian', 'alasan penggantian'])
                ->example('Produk discontinued by supplier'),
            
            ImportColumn::make('notes')
                ->label('Catatan Tambahan')
                ->rules(['nullable', 'string'])
                ->guess(['notes', 'catatan', 'catatan_tambahan', 'catatan tambahan', 'keterangan', 'note'])
                ->example('Stok lama masih ada di gudang'),
        ];
    }

    public function resolveRecord(): ?SkuReplacement
    {
        $oldSku = trim($this->data['old_sku']);
        $newSku = !empty($this->data['new_sku']) ? trim($this->data['new_sku']) : null;
        $business = !empty($this->data['business']) ? trim($this->data['business']) : 'Heinz';
        $reason = !empty($this->data['reason']) ? trim($this->data['reason']) : null;
        $notes = !empty($this->data['notes']) ? trim($this->data['notes']) : null;
        
        // Auto-fetch nama produk dari master ProductBusiness
        $oldSkuDescription = $this->getProductName($oldSku);
        $newSkuDescription = $newSku ? $this->getProductName($newSku) : null;
        
        // Tentukan status berdasarkan ada tidaknya SKU baru
        // Jika ada SKU baru: status = 'replaced' (Digantikan SKU Baru)
        // Jika belum ada SKU baru: status = 'inactive' (Belum Ditemukan Pengganti - sebagai warning)
        $status = $newSku ? SkuReplacement::STATUS_REPLACED : SkuReplacement::STATUS_INACTIVE;
        
        // Cek apakah sudah ada record dengan old_sku yang sama
        $existing = SkuReplacement::where('old_sku', $oldSku)->first();
        
        if ($existing) {
            // Update existing record
            $existing->update([
                'new_sku' => $newSku,
                'old_sku_description' => $oldSkuDescription,
                'new_sku_description' => $newSkuDescription,
                'business' => $business,
                'reason' => $reason,
                'notes' => $notes,
                'status' => $status,
                'is_active' => true,
                'updated_by' => Auth::id(),
            ]);
            
            return $existing;
        }
        
        // Create new record
        return new SkuReplacement([
            'old_sku' => $oldSku,
            'new_sku' => $newSku,
            'old_sku_description' => $oldSkuDescription,
            'new_sku_description' => $newSkuDescription,
            'business' => $business,
            'reason' => $reason,
            'notes' => $notes,
            'status' => $status,
            'is_active' => true,
            'created_by' => Auth::id(),
            'updated_by' => Auth::id(),
        ]);
    }

    /**
     * Get product name from ProductBusiness master
     */
    protected function getProductName(string $sku): ?string
    {
        try {
            $product = ProductBusiness::where('SKU_Business', $sku)
                ->where('rec_status', '1')
                ->select('SKU_description')
                ->first();
            
            return $product ? trim($product->SKU_description) : null;
            
        } catch (\Throwable $e) {
            Log::warning("Failed to fetch product name for SKU: {$sku}", ['error' => $e->getMessage()]);
            return null;
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import SKU Replacement selesai. ' . number_format($import->successful_rows) . ' baris berhasil diimport.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal.';
        }

        return $body;
    }
}
