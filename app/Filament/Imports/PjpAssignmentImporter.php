<?php

namespace App\Filament\Imports;

use App\Models\PjpAssignment;
use App\Models\PjpCode;
use App\Models\SqlServer\Retailer;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

/**
 * Importer untuk PJP Assignment
 * 
 * CSV format:
 * - Retailer Code: Kode toko
 * - Retailer: Nama toko
 * - SR CODE: Kode salesperson
 * - PJP: Kode PJP (B11-B16, B21-B26, W1-W6)
 * 
 * Import akan:
 * 1. Menyimpan data ke tabel pjp_assignments
 * 2. Mengambil original alternate_route dari SQL Server (tgu_ms_retailer)
 * 3. Mendeteksi perubahan jika ada
 */
class PjpAssignmentImporter extends Importer
{
    protected static ?string $model = PjpAssignment::class;

    protected ?string $batchId = null;

    /**
     * Job retry timeout
     */
    public function getJobRetryUntil(): ?\Carbon\CarbonInterface
    {
        return now()->addMinutes(10);
    }

    /**
     * Queue connection
     */
    public function getJobConnection(): ?string
    {
        return 'database';
    }

    /**
     * CSV delimiters - support comma and semicolon
     */
    public static function getCsvDelimiters(): array
    {
        return [',', ';', "\t"];
    }

    public static function getColumns(): array
    {
        return [
            // Retailer Code (Matching Key)
            ImportColumn::make('retailer_code')
                ->label('Kode Toko')
                ->requiredMapping()
                ->rules(['required', 'string', 'max:50'])
                ->guess([
                    'Retailer Code', 'retailer_code', 'retailercode', 
                    'kode_toko', 'kode toko', 'code', 'customer_code',
                    'outlet_code', 'toko_id'
                ])
                ->example('991393'),
            
            // Retailer Name
            ImportColumn::make('retailer_name')
                ->label('Nama Toko')
                ->rules(['nullable', 'string', 'max:255'])
                ->guess([
                    'Retailer', 'retailer_name', 'retailername',
                    'nama_toko', 'nama toko', 'business_name',
                    'store_name', 'outlet_name', 'customer_name'
                ])
                ->example('ERNA PGF-F'),
            
            // SR Code (Salesperson)
            ImportColumn::make('sr_code')
                ->label('Kode Sales')
                ->rules(['nullable', 'string', 'max:50'])
                ->guess([
                    'SR CODE', 'sr_code', 'srcode', 'sales_code',
                    'salesperson_code', 'kode_sales', 'kode sales',
                    'employee_code', 'rep_code'
                ])
                ->example('SR001'),
            
            // PJP Code
            ImportColumn::make('pjp_code')
                ->label('Kode PJP')
                ->requiredMapping()
                ->rules(['required', 'string', 'max:10'])
                ->guess([
                    'PJP', 'pjp_code', 'pjpcode', 'kode_pjp',
                    'kode pjp', 'alternate_route', 'route_code',
                    'visit_code', 'schedule_code'
                ])
                ->example('B11'),
        ];
    }

    public function resolveRecord(): ?PjpAssignment
    {
        $retailerCode = trim($this->data['retailer_code'] ?? '');
        $pjpCode = strtoupper(trim($this->data['pjp_code'] ?? ''));
        
        if (empty($retailerCode) || empty($pjpCode)) {
            return null;
        }

        // Validate PJP code exists
        $pjpCodeModel = PjpCode::where('code', $pjpCode)->first();
        if (!$pjpCodeModel) {
            Log::warning("Invalid PJP code: {$pjpCode} for retailer: {$retailerCode}");
            // Still allow import but log warning
        }

        // Generate batch ID if not set
        if (empty($this->batchId)) {
            $this->batchId = 'PJP-' . now()->format('Ymd-His') . '-' . Str::random(6);
        }

        // Get original alternate_route from SQL Server
        $originalAlternateRoute = $this->getOriginalAlternateRoute($retailerCode);

        // Detect if there's a change
        $hasChange = $originalAlternateRoute !== null && 
                     strtoupper($originalAlternateRoute) !== $pjpCode;

        // Prepare data
        $importData = [
            'import_batch_id' => $this->batchId,
            'retailer_code' => $retailerCode,
            'retailer_name' => trim($this->data['retailer_name'] ?? ''),
            'sr_code' => trim($this->data['sr_code'] ?? ''),
            'sr_name' => null, // Can be filled later from lookup
            'pjp_code' => $pjpCode,
            'pjp_code_id' => $pjpCodeModel?->id,
            'original_alternate_route' => $originalAlternateRoute,
            'has_change' => $hasChange,
            'is_synced' => false,
            'synced_at' => null,
            'synced_by' => null,
            'imported_by' => Auth::id(),
        ];

        // Check if same retailer_code already exists (update existing)
        $existingAssignment = PjpAssignment::where('retailer_code', $retailerCode)->first();
        
        if ($existingAssignment) {
            // Update existing record
            // Re-detect change based on current original value
            if ($existingAssignment->original_alternate_route !== null) {
                $importData['original_alternate_route'] = $existingAssignment->original_alternate_route;
                $importData['has_change'] = strtoupper($existingAssignment->original_alternate_route) !== $pjpCode;
            }
            
            // If PJP changed, reset sync status
            if ($existingAssignment->pjp_code !== $pjpCode) {
                $importData['is_synced'] = false;
                $importData['synced_at'] = null;
                $importData['synced_by'] = null;
            }
            
            $existingAssignment->fill($importData);
            return $existingAssignment;
        }

        return new PjpAssignment($importData);
    }

    /**
     * Get original alternate_route from SQL Server
     */
    protected function getOriginalAlternateRoute(string $retailerCode): ?string
    {
        try {
            $retailer = Retailer::where('code', $retailerCode)->first();
            return $retailer?->alternate_route;
        } catch (\Throwable $e) {
            Log::warning("Failed to get alternate_route for retailer: {$retailerCode}", [
                'error' => $e->getMessage()
            ]);
            return null;
        }
    }

    /**
     * After save hook - link PJP code if not already linked
     */
    protected function afterSave(): void
    {
        /** @var PjpAssignment $record */
        $record = $this->record;
        
        // Link PJP code if not already linked
        if (empty($record->pjp_code_id) && !empty($record->pjp_code)) {
            $record->linkPjpCode();
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $successCount = $import->successful_rows;
        $failedCount = $import->getFailedRowsCount();
        
        $body = "Import PJP selesai: {$successCount} baris berhasil diimport.";
        
        if ($failedCount > 0) {
            $body .= " {$failedCount} baris gagal.";
        }
        
        return $body;
    }

    /**
     * Get rows count for chunking
     */
    public function getJobBatchSize(): int
    {
        return 100;
    }
}
