<?php

namespace App\Filament\Imports;

use App\Filament\Imports\Concerns\ValidatesCsvFormat;
use App\Models\VendorSalesOrderD;
use App\Models\VendorSalesOrderH;
use Carbon\Carbon;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Importer untuk Vendor Sales Order Detail
 * 
 * CSV Format: dome747_salesorder_items_*.csv (13 columns)
 * Config: config/csv_formats.php -> vendor_sales_order_d
 * 
 * Columns: site_code,sales_order_number,type,line_number,stock_keeping_unit,
 *          unit_quantity,unit,eaches_quantity,unit_price,gross_value,
 *          discount_percentage,line_net_value,last_updated_at
 * 
 * @see config/csv_formats.php for format validation
 */
class VendorSalesOrderDImporter extends Importer
{
    use ValidatesCsvFormat;
    
    /**
     * Config key for CSV format validation
     * @see config/csv_formats.php
     */
    protected static function getCsvFormatKey(): string
    {
        return 'vendor_sales_order_d';
    }
    protected static ?string $model = VendorSalesOrderD::class;

    /**
     * Job retry timeout
     */
    public function getJobRetryUntil(): ?\Carbon\CarbonInterface
    {
        return now()->addMinutes(30);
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
        return [',', ';', "\t", '|'];
    }

    /**
     * Get CSV header row number
     */
    public static function getHeaderRowNumber(): int
    {
        return 1;
    }

    /**
     * Pre-process CSV header - trim whitespace from column names
     * This fixes issues with CSV headers like " unit_price " having spaces
     */
    public function prepareForValidation(array $data): array
    {
        $trimmedData = [];
        foreach ($data as $key => $value) {
            $trimmedKey = trim($key);
            $trimmedData[$trimmedKey] = is_string($value) ? trim($value) : $value;
        }
        return $trimmedData;
    }

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('site_code')
                ->requiredMapping()
                ->ignoreBlankState()
                ->guess(self::withSpaceVariants([
                    'site_code', 'site', 'sitecode', 'site code', 
                    'kode_site', 'kode site', 'outlet', 'store_code'
                ]))
                ->rules(['required', 'string', 'max:50']),

            ImportColumn::make('sales_order_number')
                ->requiredMapping()
                ->guess(self::withSpaceVariants([
                    'sales_order_number', 'so_number', 'order_number', 'so number',
                    'sales order number', 'no_so', 'nomor_so', 'so', 'order_no',
                    'salesordernumber', 'ordernumber', 'po_number', 'ponumber'
                ]))
                ->rules([
                    'required',
                    'string',
                    'max:100',
                    // Tidak boleh null, kosong, "0", atau mengandung spasi
                    function (string $attribute, $value, $fail) {
                        $trimmed = trim($value ?? '');
                        if ($trimmed === '' || $trimmed === '0') {
                            $fail('Sales Order Number tidak boleh kosong atau 0.');
                        }
                        if (preg_match('/\s/', $trimmed)) {
                            $fail('Sales Order Number tidak boleh mengandung spasi.');
                        }
                    },
                ]),

            ImportColumn::make('type')
                ->ignoreBlankState()
                ->guess(self::withSpaceVariants(['type', 'tipe', 'order_type', 'jenis', 'kategori']))
                ->rules(['nullable', 'string', 'max:10']),

            ImportColumn::make('line_number')
                ->requiredMapping()
                ->guess(self::withSpaceVariants([
                    'line_number', 'line', 'line_no', 'no', 'lineno', 'line no',
                    'nomor_baris', 'baris', 'row', 'row_number', 'item_no', 'itemno',
                    'seq', 'sequence', 'linenumber'
                ]))
                ->rules(['required'])
                ->castStateUsing(fn (?string $state): int => (int) ($state ?? 1)),

            ImportColumn::make('stock_keeping_unit')
                ->requiredMapping()
                ->guess(self::withSpaceVariants([
                    'stock_keeping_unit', 'sku', 'product_code', 'item_code',
                    'kode_produk', 'kode_barang', 'barang', 'product', 'item',
                    'stockkeepingunit', 'productcode', 'itemcode', 'material',
                    'material_code', 'kode_sku', 'sku_code', 'article'
                ]))
                ->rules(['required', 'string', 'max:50']),

            ImportColumn::make('unit_quantity')
                ->requiredMapping()
                ->guess(self::withSpaceVariants([
                    'unit_quantity', 'quantity', 'qty', 'jumlah', 'kuantitas',
                    'unitquantity', 'order_qty', 'orderqty', 'qtyorder', 'qty_order',
                    'unit_qty', 'unitqty', 'amount', 'pcs'
                ]))
                ->rules(['required'])
                ->castStateUsing(fn (?string $state): float => self::parseNumericValue($state)),

            ImportColumn::make('unit')
                ->requiredMapping()
                ->guess(self::withSpaceVariants([
                    'unit', 'uom', 'satuan', 'unit_of_measure', 'unitofmeasure',
                    'measure', 'kemasan', 'packaging', 'pack', 'units'
                ]))
                ->rules(['required', 'string', 'max:20']),

            ImportColumn::make('eaches_quantity')
                ->ignoreBlankState()
                ->guess(self::withSpaceVariants([
                    'eaches_quantity', 'eaches', 'pcs', 'pieces', 'eachesquantity',
                    'qty_pcs', 'pcs_qty', 'each_qty', 'satuan_kecil'
                ]))
                ->rules(['nullable'])
                ->castStateUsing(fn (?string $state): float => self::parseNumericValue($state)),

            ImportColumn::make('unit_price')
                ->requiredMapping()
                ->guess(self::withSpaceVariants([
                    'unit_price', 'price', 'harga', 'unitprice', 'harga_satuan',
                    'price_unit', 'priceunit', 'cost', 'harga_unit', 'nilai_satuan'
                ]))
                ->rules(['required'])
                ->castStateUsing(fn (?string $state): float => self::parseNumericValue($state)),

            ImportColumn::make('gross_value')
                ->requiredMapping()
                ->guess(self::withSpaceVariants([
                    'gross_value', 'gross', 'subtotal', 'grossvalue', 'bruto',
                    'nilai_bruto', 'total_gross', 'gross_total', 'nilai_kotor',
                    'amount', 'total', 'line_amount', 'lineamount'
                ]))
                ->rules(['required'])
                ->castStateUsing(fn (?string $state): float => self::parseNumericValue($state)),

            ImportColumn::make('discount_percentage')
                ->ignoreBlankState()
                ->guess(self::withSpaceVariants([
                    'discount_percentage', 'discount', 'disc', 'discountpercentage',
                    'diskon', 'potongan', 'disc_pct', 'discount_pct', 'discpct',
                    'persen_diskon', 'diskon_persen'
                ]))
                ->rules(['nullable'])
                ->castStateUsing(fn (?string $state): float => self::parseNumericValue($state)),

            ImportColumn::make('line_net_value')
                ->requiredMapping()
                ->guess(self::withSpaceVariants([
                    'line_net_value', 'net_value', 'line_total', 'total', 
                    'linenetvalue', 'netvalue', 'netto', 'nilai_netto',
                    'nilai_bersih', 'net_amount', 'netamount', 'linetotal',
                    'line_amount', 'subtotal_net', 'net'
                ]))
                ->rules(['required'])
                ->castStateUsing(fn (?string $state): float => self::parseNumericValue($state)),

            // CSV column: last_updated_at -> vendor_last_updated_at
            ImportColumn::make('vendor_last_updated_at')
                ->ignoreBlankState()
                ->guess(self::withSpaceVariants([
                    'last_updated_at', 'updated_at', 'last_update', 'lastupdatedat',
                    'updatedat', 'lastupdate', 'tanggal_update', 'modified_at',
                    'modifiedat', 'modified', 'changed_at', 'timestamp'
                ]))
                ->rules(['nullable'])
                ->castStateUsing(function (?string $state): ?string {
                    if (empty($state)) {
                        return now()->format('Y-m-d H:i:s');
                    }
                    $state = trim($state);
                    // Try DD/MM/YYYY H.i format first (vendor format: 07/01/2026 20.35)
                    try {
                        return Carbon::createFromFormat('d/m/Y H.i', $state)->format('Y-m-d H:i:s');
                    } catch (\Exception $e) {
                        // Try DD/MM/YYYY format
                        try {
                            return Carbon::createFromFormat('d/m/Y', $state)->format('Y-m-d H:i:s');
                        } catch (\Exception $e2) {
                            // Fallback to Carbon::parse
                            try {
                                return Carbon::parse($state)->format('Y-m-d H:i:s');
                            } catch (\Exception $e3) {
                                return now()->format('Y-m-d H:i:s');
                            }
                        }
                    }
                }),
        ];
    }

    /**
     * Generate column name variants with leading/trailing spaces
     * This handles CSV headers like " unit_price " with spaces
     */
    protected static function withSpaceVariants(array $names): array
    {
        $result = [];
        foreach ($names as $name) {
            $result[] = $name;
            $result[] = ' ' . $name;
            $result[] = $name . ' ';
            $result[] = ' ' . $name . ' ';
        }
        return $result;
    }

    /**
     * Parse numeric value from CSV
     * CSV Format menggunakan KOMA sebagai thousand separator (6,790 = 6790)
     * BUKAN decimal separator (6,790 ≠ 6.79)
     * Also handles values like " -   " (dash with spaces)
     */
    protected static function parseNumericValue(?string $state): float
    {
        if ($state === null || trim($state) === '' || trim($state) === '-') {
            return 0.0;
        }

        $value = trim($state);
        
        // Remove quotes if any (from CSV parsing)
        $value = trim($value, '"\' ');
        $value = trim($value);
        
        // Handle dash as zero
        if ($value === '-' || $value === '' || preg_match('/^-\s*$/', $value)) {
            return 0.0;
        }

        // Vendor CSV format: comma is THOUSAND separator, not decimal
        // Examples from CSV:
        // " 6,790 " = 6790 (NOT 6.79)
        // " 75,369 " = 75369 (NOT 75.37)
        // "348,670" = 348670
        
        // Check if has both dots and commas - need to determine which is thousand sep
        if (str_contains($value, '.') && str_contains($value, ',')) {
            // Check order: Indonesian (1.234,56) vs US (1,234.56)
            $lastDotPos = strrpos($value, '.');
            $lastCommaPos = strrpos($value, ',');
            
            if ($lastDotPos < $lastCommaPos) {
                // Format: 1.234.567,89 (dots before comma = Indonesian)
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                // Format: 1,234,567.89 (commas before dot = US)
                $value = str_replace(',', '', $value);
            }
        } elseif (str_contains($value, ',') && !str_contains($value, '.')) {
            // Format: 6,790 or 348,670 (comma = thousand separator)
            // Remove comma to get raw number
            $value = str_replace(',', '', $value);
        } elseif (str_contains($value, '.') && !str_contains($value, ',')) {
            // Format: 6.79 (dot = decimal) - rare in vendor CSV
            // Keep as is
        }
        // else: plain number like 348670 - keep as is

        return (float) $value;
    }

    /**
     * Resolve record - find or create based on header + line_number
     */
    public function resolveRecord(): ?VendorSalesOrderD
    {
        $userId = Auth::id();
        $soNumber = trim($this->data['sales_order_number'] ?? '');
        $lineNumber = $this->data['line_number'] ?? 0;

        // Validasi: tidak boleh null, kosong, "0", atau mengandung spasi
        if (empty($soNumber) || $soNumber === '0' || preg_match('/\s/', $soNumber)) {
            Log::warning('VendorSalesOrderD: SO Number tidak valid (kosong, 0, atau ada spasi)', [
                'raw_value' => $this->data['sales_order_number'] ?? 'NULL',
                'line_number' => $lineNumber,
            ]);
            return null;
        }

        // Find the header first
        $header = VendorSalesOrderH::where('user_id', $userId)
            ->where('sales_order_number', $soNumber)
            ->first();

        if (!$header) {
            // Header not found - skip this detail
            Log::warning("VendorSalesOrderD: Header not found for SO {$soNumber}");
            return null;
        }

        return VendorSalesOrderD::firstOrNew([
            'vendor_sales_order_h_id' => $header->id,
            'line_number' => $lineNumber,
        ]);
    }

    /**
     * Before save - set header_id
     */
    protected function beforeSave(): void
    {
        $userId = Auth::id();
        $soNumber = $this->data['sales_order_number'] ?? null;

        if ($soNumber && !$this->record->vendor_sales_order_h_id) {
            $header = VendorSalesOrderH::where('user_id', $userId)
                ->where('sales_order_number', $soNumber)
                ->first();

            if ($header) {
                $this->record->vendor_sales_order_h_id = $header->id;
            }
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import Vendor Sales Order Detail selesai. ' . number_format($import->successful_rows) . ' baris berhasil diimport.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal.';
        }

        return $body;
    }
}
