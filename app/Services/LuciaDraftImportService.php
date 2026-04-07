<?php

namespace App\Services;

use App\Models\SqlServer\DomeLuciaImportDraftH;
use App\Models\SqlServer\DomeLuciaImportDraftD;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Service untuk import CSV Lucia langsung ke SQL Server
 * 
 * Flow: CSV → SQL Server (dome_lucia_import_draft_h/d) → validasi → RCM
 * 
 * Fitur:
 * - Import Header dan Detail dalam satu proses
 * - Metadata tracking (timestamp, filename, folder, file size)
 * - Format validation sebelum import
 * - Batch processing untuk performance
 */
class LuciaDraftImportService
{
    /**
     * Import timestamp untuk session ini
     */
    protected Carbon $importTimestamp;

    /**
     * Import batch identifier
     */
    protected string $importBatch;

    /**
     * File metadata
     */
    protected array $fileMetadata = [];

    /**
     * Constructor
     */
    public function __construct()
    {
        $this->importTimestamp = now();
        $this->importBatch = 'LUC-' . $this->importTimestamp->format('YmdHis') . '-' . (Auth::id() ?? 0);
    }

    /**
     * Import Header CSV ke SQL Server
     * 
     * @param UploadedFile $file File CSV yang diupload
     * @param string|null $areaCode Area code (rec_areacode)
     * @param string|null $sourceFolder Folder asal file
     * @return array ['success' => bool, 'imported' => int, 'errors' => array, 'batch' => string]
     */
    public function importHeader(UploadedFile $file, ?string $areaCode = null, ?string $sourceFolder = null): array
    {
        $this->setFileMetadata($file, $sourceFolder);

        $result = [
            'success' => false,
            'imported' => 0,
            'skipped' => 0,
            'errors' => [],
            'batch' => $this->importBatch,
            'file_info' => $this->fileMetadata,
        ];

        try {
            // Read CSV file
            $rows = $this->readCsvFile($file);
            
            if (empty($rows)) {
                $result['errors'][] = 'File CSV kosong atau tidak dapat dibaca';
                return $result;
            }

            // Process each row
            $rowNumber = 1; // Header row = 1, data starts at 2
            foreach ($rows as $row) {
                $rowNumber++;
                
                try {
                    $header = $this->createHeaderFromRow($row, $areaCode, $rowNumber);
                    if ($header) {
                        $result['imported']++;
                    } else {
                        $result['skipped']++;
                    }
                } catch (\Throwable $e) {
                    $result['errors'][] = "Row {$rowNumber}: " . $e->getMessage();
                    Log::warning('LuciaDraftImport Header Error', [
                        'row' => $rowNumber,
                        'error' => $e->getMessage(),
                        'data' => $row,
                    ]);
                }
            }

            $result['success'] = $result['imported'] > 0;

        } catch (\Throwable $e) {
            $result['errors'][] = 'Import error: ' . $e->getMessage();
            Log::error('LuciaDraftImport Header Failed', [
                'error' => $e->getMessage(),
                'file' => $file->getClientOriginalName(),
            ]);
        }

        return $result;
    }

    /**
     * Import Detail CSV ke SQL Server
     * 
     * @param UploadedFile $file File CSV yang diupload
     * @param string|null $sourceFolder Folder asal file
     * @return array ['success' => bool, 'imported' => int, 'errors' => array, 'batch' => string]
     */
    public function importDetail(UploadedFile $file, ?string $sourceFolder = null): array
    {
        $this->setFileMetadata($file, $sourceFolder);

        $result = [
            'success' => false,
            'imported' => 0,
            'skipped' => 0,
            'linked' => 0,
            'errors' => [],
            'batch' => $this->importBatch,
            'file_info' => $this->fileMetadata,
        ];

        try {
            // Read CSV file
            $rows = $this->readCsvFile($file);
            
            if (empty($rows)) {
                $result['errors'][] = 'File CSV kosong atau tidak dapat dibaca';
                return $result;
            }

            // Build header lookup by SO number (from same batch or recent imports)
            $headerLookup = $this->buildHeaderLookup();

            // Process each row
            $rowNumber = 1;
            foreach ($rows as $row) {
                $rowNumber++;
                
                try {
                    $detail = $this->createDetailFromRow($row, $headerLookup, $rowNumber);
                    if ($detail) {
                        $result['imported']++;
                        if ($detail->dome_lucia_import_draft_h_id) {
                            $result['linked']++;
                        }
                    } else {
                        $result['skipped']++;
                    }
                } catch (\Throwable $e) {
                    $result['errors'][] = "Row {$rowNumber}: " . $e->getMessage();
                    Log::warning('LuciaDraftImport Detail Error', [
                        'row' => $rowNumber,
                        'error' => $e->getMessage(),
                        'data' => $row,
                    ]);
                }
            }

            $result['success'] = $result['imported'] > 0;

        } catch (\Throwable $e) {
            $result['errors'][] = 'Import error: ' . $e->getMessage();
            Log::error('LuciaDraftImport Detail Failed', [
                'error' => $e->getMessage(),
                'file' => $file->getClientOriginalName(),
            ]);
        }

        return $result;
    }

    /**
     * Import Both Header & Detail from combined CSV
     * 
     * @param UploadedFile $headerFile Header CSV file
     * @param UploadedFile $detailFile Detail CSV file
     * @param string|null $areaCode Area code
     * @param string|null $sourceFolder Folder asal
     * @return array Combined result
     */
    public function importBoth(
        UploadedFile $headerFile, 
        UploadedFile $detailFile, 
        ?string $areaCode = null, 
        ?string $sourceFolder = null
    ): array {
        // Import headers first
        $headerResult = $this->importHeader($headerFile, $areaCode, $sourceFolder);
        
        // Then import details (they will auto-link to headers)
        $detailResult = $this->importDetail($detailFile, $sourceFolder);

        return [
            'success' => $headerResult['success'] || $detailResult['success'],
            'batch' => $this->importBatch,
            'header' => $headerResult,
            'detail' => $detailResult,
        ];
    }

    /**
     * Set file metadata
     */
    protected function setFileMetadata(UploadedFile $file, ?string $sourceFolder = null): void
    {
        $this->fileMetadata = [
            'filename' => $file->getClientOriginalName(),
            'folder' => $sourceFolder ?? dirname($file->getRealPath()),
            'size' => $file->getSize(),
            'mime_type' => $file->getMimeType(),
            'extension' => $file->getClientOriginalExtension(),
            'modified_at' => Carbon::createFromTimestamp(filemtime($file->getRealPath())),
        ];
    }

    /**
     * Read CSV file and return array of rows
     */
    protected function readCsvFile(UploadedFile $file): array
    {
        $rows = [];
        $handle = fopen($file->getRealPath(), 'r');
        
        if (!$handle) {
            throw new \RuntimeException('Cannot open CSV file');
        }

        // Detect delimiter
        $firstLine = fgets($handle);
        rewind($handle);
        $delimiter = $this->detectDelimiter($firstLine);

        // Read header row
        $headers = fgetcsv($handle, 0, $delimiter);
        if (!$headers) {
            fclose($handle);
            return [];
        }

        // Normalize headers (lowercase, trim)
        $headers = array_map(fn($h) => strtolower(trim($h ?? '')), $headers);

        // Read data rows
        while (($row = fgetcsv($handle, 0, $delimiter)) !== false) {
            if (count($row) === count($headers)) {
                $rows[] = array_combine($headers, $row);
            }
        }

        fclose($handle);
        return $rows;
    }

    /**
     * Detect CSV delimiter
     */
    protected function detectDelimiter(string $line): string
    {
        $delimiters = [',', ';', "\t", '|'];
        $counts = [];

        foreach ($delimiters as $d) {
            $counts[$d] = substr_count($line, $d);
        }

        return array_search(max($counts), $counts) ?: ',';
    }

    /**
     * Create Header record from CSV row
     */
    protected function createHeaderFromRow(array $row, ?string $areaCode, int $rowNumber): ?DomeLuciaImportDraftH
    {
        // Map CSV columns to model fields
        $soNumber = $this->getValue($row, ['sales_order_number', 'so_number', 'order_number', 'so']);
        
        // Validate SO number
        $soNumber = trim($soNumber ?? '');
        if (empty($soNumber) || $soNumber === '0' || preg_match('/\s/', $soNumber)) {
            Log::debug('LuciaDraftImport: Skipping invalid SO number', ['row' => $rowNumber, 'so' => $soNumber]);
            return null;
        }

        // Check for existing record (same SO number in draft)
        $existing = DomeLuciaImportDraftH::where('sales_order_number', $soNumber)
            ->whereNull('synced_at') // Belum sync ke RCM
            ->first();

        $header = $existing ?? new DomeLuciaImportDraftH();

        // CSV Data
        $header->site_code = $this->getValue($row, ['site_code', 'site', 'sitecode']);
        $header->sales_order_number = $soNumber;
        $header->type = $this->getValue($row, ['type', 'tipe', 'order_type']);
        $header->auxiliary_number = $this->getValue($row, ['auxiliary_number', 'aux_number', 'reference']);
        $header->company_code = $this->getValue($row, ['company_code', 'companycode', 'company']);
        $header->customer_purchase_order_number = $this->getValue($row, ['customer_purchase_order_number', 'po_number', 'cust_po']);
        $header->van_eod_number = $this->getValue($row, ['van_eod_number', 'vaneodnumber', 'van_eod']);
        $header->cashbill_number = $this->getValue($row, ['cashbill_number', 'cashbillnumber', 'cashbill']);
        $header->retailer_code = $this->getValue($row, ['retailer_code', 'retailer', 'customer_code', 'cust_code']);
        $header->sales_representative_code = $this->getValue($row, ['sales_representative_code', 'sr_code', 'salesman']);
        $header->order_date = $this->parseDate($this->getValue($row, ['date', 'order_date', 'so_date', 'tanggal']));
        $header->terms = $this->parseInt($this->getValue($row, ['terms', 'payment_terms', 'term']));
        $header->remarks = $this->getValue($row, ['remarks', 'remark', 'notes', 'catatan']);
        $header->billing_retailer_code = $this->getValue($row, ['billing_retailer_code', 'billingretailercode', 'bill_to']);
        $header->invoice_discount = $this->parseDecimal($this->getValue($row, ['invoice_discount', 'discount', 'diskon']));
        $header->line_count = $this->parseInt($this->getValue($row, ['line_count', 'total_lines', 'lines']));
        $header->net_value = $this->parseDecimal($this->getValue($row, ['net_value', 'total', 'amount', 'grand_total']));
        $header->vendor_status = $this->getValue($row, ['status', 'vendor_status', 'order_status']);
        $header->vendor_last_updated_at = $this->parseDateTime($this->getValue($row, ['last_updated_at', 'updated_at', 'modified_at']));

        // RCM Area
        $header->rec_areacode = $areaCode;
        $header->payment_method = $header->terms == 0 ? 0 : 1;

        // Format validation flag
        $header->is_format_valid = true; // CSV format sudah divalidasi sebelum sampai sini

        // Import Metadata
        $header->import_timestamp = $this->importTimestamp;
        $header->import_filename = $this->fileMetadata['filename'] ?? '';
        $header->import_folder = $this->fileMetadata['folder'] ?? null;
        $header->import_user_id = Auth::id();
        $header->import_user_name = Auth::user()?->name;
        $header->import_batch = $this->importBatch;
        $header->import_row_number = $rowNumber;
        $header->import_file_size = $this->fileMetadata['size'] ?? null;
        $header->import_file_modified_at = $this->fileMetadata['modified_at'] ?? null;
        $header->import_source_system = 'LUCIA';
        $header->import_metadata = [
            'mime_type' => $this->fileMetadata['mime_type'] ?? null,
            'extension' => $this->fileMetadata['extension'] ?? null,
            'imported_via' => 'LuciaDraftImportService',
            'laravel_version' => app()->version(),
        ];

        $header->save();

        return $header;
    }

    /**
     * Create Detail record from CSV row
     */
    protected function createDetailFromRow(array $row, Collection $headerLookup, int $rowNumber): ?DomeLuciaImportDraftD
    {
        // Map CSV columns to model fields
        $soNumber = $this->getValue($row, ['sales_order_number', 'so_number', 'order_number', 'so']);
        $sku = $this->getValue($row, ['stock_keeping_unit', 'sku', 'product_code', 'item_code']);
        
        // Validate required fields
        $soNumber = trim($soNumber ?? '');
        $sku = trim($sku ?? '');
        
        if (empty($soNumber) || empty($sku)) {
            Log::debug('LuciaDraftImport Detail: Skipping invalid row', [
                'row' => $rowNumber,
                'so' => $soNumber,
                'sku' => $sku,
            ]);
            return null;
        }

        // Find header ID
        $headerId = $headerLookup->get($soNumber);

        $detail = new DomeLuciaImportDraftD();

        // Foreign Key
        $detail->dome_lucia_import_draft_h_id = $headerId;

        // CSV Data
        $detail->site_code = $this->getValue($row, ['site_code', 'site', 'sitecode']);
        $detail->sales_order_number = $soNumber;
        $detail->type = $this->getValue($row, ['type', 'tipe', 'order_type']);
        $detail->line_number = $this->parseInt($this->getValue($row, ['line_number', 'line', 'line_no', 'item_line']));
        $detail->stock_keeping_unit = $sku;
        $detail->unit_quantity = $this->parseDecimal($this->getValue($row, ['unit_quantity', 'quantity', 'qty', 'jumlah']));
        $detail->unit = $this->getValue($row, ['unit', 'uom', 'satuan']);
        $detail->eaches_quantity = $this->parseDecimal($this->getValue($row, ['eaches_quantity', 'eaches', 'pcs']));
        $detail->unit_price = $this->parseDecimal($this->getValue($row, ['unit_price', 'price', 'harga']));
        $detail->gross_value = $this->parseDecimal($this->getValue($row, ['gross_value', 'gross', 'subtotal']));
        $detail->discount_percentage = $this->parseDecimal($this->getValue($row, ['discount_percentage', 'discount', 'disc']));
        $detail->line_net_value = $this->parseDecimal($this->getValue($row, ['line_net_value', 'net_value', 'netto', 'total']));
        $detail->vendor_last_updated_at = $this->parseDateTime($this->getValue($row, ['last_updated_at', 'updated_at']));

        // Import Metadata
        $detail->import_timestamp = $this->importTimestamp;
        $detail->import_filename = $this->fileMetadata['filename'] ?? '';
        $detail->import_folder = $this->fileMetadata['folder'] ?? null;
        $detail->import_batch = $this->importBatch;
        $detail->import_row_number = $rowNumber;
        $detail->import_metadata = [
            'mime_type' => $this->fileMetadata['mime_type'] ?? null,
            'extension' => $this->fileMetadata['extension'] ?? null,
            'imported_via' => 'LuciaDraftImportService',
            'header_found' => $headerId !== null,
        ];

        $detail->save();

        return $detail;
    }

    /**
     * Build header lookup for linking details
     */
    protected function buildHeaderLookup(): Collection
    {
        // Get recent headers (last 7 days) that haven't been synced
        return DomeLuciaImportDraftH::whereNull('synced_at')
            ->whereNull('deleted_at')
            ->where('import_timestamp', '>=', now()->subDays(7))
            ->pluck('id', 'sales_order_number');
    }

    // ==================== HELPER METHODS ====================

    /**
     * Get value from row by multiple possible column names
     */
    protected function getValue(array $row, array $possibleColumns): ?string
    {
        foreach ($possibleColumns as $col) {
            $col = strtolower($col);
            if (isset($row[$col]) && $row[$col] !== '') {
                return trim($row[$col]);
            }
        }
        return null;
    }

    /**
     * Parse date value
     */
    protected function parseDate(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $value = trim($value);

        // Try DD/MM/YYYY format first (Indonesian)
        try {
            return Carbon::createFromFormat('d/m/Y', $value)->format('Y-m-d');
        } catch (\Exception $e) {
            // Try DD/MM/YYYY H.i format
            try {
                return Carbon::createFromFormat('d/m/Y H.i', $value)->format('Y-m-d');
            } catch (\Exception $e2) {
                // Fallback to Carbon::parse
                try {
                    return Carbon::parse($value)->format('Y-m-d');
                } catch (\Exception $e3) {
                    return null;
                }
            }
        }
    }

    /**
     * Parse datetime value
     */
    protected function parseDateTime(?string $value): ?string
    {
        if (empty($value)) {
            return null;
        }

        $value = trim($value);

        // Try DD/MM/YYYY H.i format first (vendor format)
        try {
            return Carbon::createFromFormat('d/m/Y H.i', $value)->format('Y-m-d H:i:s');
        } catch (\Exception $e) {
            // Try DD/MM/YYYY format
            try {
                return Carbon::createFromFormat('d/m/Y', $value)->format('Y-m-d H:i:s');
            } catch (\Exception $e2) {
                // Fallback to Carbon::parse
                try {
                    return Carbon::parse($value)->format('Y-m-d H:i:s');
                } catch (\Exception $e3) {
                    return null;
                }
            }
        }
    }

    /**
     * Parse integer value
     */
    protected function parseInt(?string $value): int
    {
        if (empty($value)) {
            return 0;
        }
        return (int) trim($value);
    }

    /**
     * Parse decimal value (handles comma as thousand separator)
     */
    protected function parseDecimal(?string $value): float
    {
        if ($value === null || trim($value) === '') {
            return 0.0;
        }

        $value = trim($value, '"\' ');

        // Handle both dot and comma
        if (str_contains($value, '.') && str_contains($value, ',')) {
            $lastDotPos = strrpos($value, '.');
            $lastCommaPos = strrpos($value, ',');
            
            if ($lastDotPos < $lastCommaPos) {
                // Indonesian format: 1.234.567,89
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                // US format: 1,234,567.89
                $value = str_replace(',', '', $value);
            }
        } elseif (str_contains($value, ',') && !str_contains($value, '.')) {
            // Comma as thousand separator: 6,790 = 6790
            $value = str_replace(',', '', $value);
        }

        return (float) $value;
    }

    // ==================== STATIC HELPERS ====================

    /**
     * Get import statistics for a batch
     */
    public static function getBatchStatistics(string $batch): array
    {
        $headerCount = DomeLuciaImportDraftH::where('import_batch', $batch)->count();
        $detailCount = DomeLuciaImportDraftD::where('import_batch', $batch)->count();
        
        $validatedCount = DomeLuciaImportDraftH::where('import_batch', $batch)
            ->whereNotNull('validated_at')
            ->count();

        $syncedCount = DomeLuciaImportDraftH::where('import_batch', $batch)
            ->where('sync_status', 'SYNCED')
            ->count();

        return [
            'batch' => $batch,
            'headers' => $headerCount,
            'details' => $detailCount,
            'validated' => $validatedCount,
            'synced' => $syncedCount,
        ];
    }
}
