<?php

namespace App\Filament\Imports;

use App\Filament\Imports\Concerns\ValidatesCsvFormat;
use App\Models\VendorSalesOrderH;
use Carbon\Carbon;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Log;

/**
 * Importer untuk Vendor Sales Order Header
 * 
 * CSV Format: dome747_salesorders_*.csv (19 columns)
 * Config: config/csv_formats.php -> vendor_sales_order_h
 * 
 * Columns: site_code,sales_order_number,type,auxiliary_number,company_code,
 *          customer_purchase_order_number,van_eod_number,cashbill_number,
 *          retailer_code,sales_representative_code,date,terms,remarks,
 *          billing_retailer_code,invoice_discount,line_count,net_value,
 *          status,last_updated_at
 * 
 * @see config/csv_formats.php for format validation
 */
class VendorSalesOrderHImporter extends Importer
{
    use ValidatesCsvFormat;
    
    /**
     * Config key for CSV format validation
     * @see config/csv_formats.php
     */
    protected static function getCsvFormatKey(): string
    {
        return 'vendor_sales_order_h';
    }
    protected static ?string $model = VendorSalesOrderH::class;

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
     * Additional form fields for import modal - Area selection like SoHeadImporter
     */
    public static function getOptionsFormComponents(): array
    {
        return [
            Select::make('rec_areacode')
                ->label('Pilih Area Gudang')
                ->options(function () {
                    // Hanya tampilkan area yang ada mapping rak-nya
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
                        // Fallback if SQL Server unavailable
                        return config('warehouse.area_options', []);
                    }
                })
                ->required()
                ->native(false)
                ->searchable()
                ->helperText('Area akan digunakan untuk generate invoice staging'),
        ];
    }

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('site_code')
                ->requiredMapping()
                ->ignoreBlankState()
                ->guess([
                    'site_code', 'site', 'sitecode', 'site code',
                    'kode_site', 'kode site', 'outlet', 'store_code', 'storecode'
                ])
                ->rules(['required', 'string', 'max:50']),

            ImportColumn::make('sales_order_number')
                ->requiredMapping()
                ->guess([
                    'sales_order_number', 'so_number', 'order_number', 'so number',
                    'sales order number', 'no_so', 'nomor_so', 'so', 'order_no',
                    'salesordernumber', 'ordernumber', 'po_number', 'ponumber'
                ])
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
                ->guess(['type', 'tipe', 'order_type', 'jenis', 'kategori', 'ordertype'])
                ->rules(['nullable', 'string', 'max:10']),

            ImportColumn::make('auxiliary_number')
                ->ignoreBlankState()
                ->guess([
                    'auxiliary_number', 'aux_number', 'auxiliarynumber', 'auxnumber',
                    'reference', 'ref_no', 'refno', 'reference_number'
                ])
                ->rules(['nullable', 'string', 'max:100']),

            ImportColumn::make('company_code')
                ->ignoreBlankState()
                ->guess([
                    'company_code', 'companycode', 'company', 'kode_perusahaan',
                    'corp_code', 'corpcode', 'branch_code', 'branchcode'
                ])
                ->rules(['nullable', 'string', 'max:50']),

            ImportColumn::make('customer_purchase_order_number')
                ->ignoreBlankState()
                ->guess([
                    'customer_purchase_order_number', 'po_number', 'ponumber',
                    'customerpurchaseordernumber', 'cust_po', 'custpo',
                    'customer_po', 'customerpo', 'po_cust', 'pocust'
                ])
                ->rules(['nullable', 'string', 'max:100']),

            ImportColumn::make('van_eod_number')
                ->ignoreBlankState()
                ->guess([
                    'van_eod_number', 'vaneodnumber', 'van_eod', 'vaneod',
                    'eod_number', 'eodnumber', 'van_no', 'vanno'
                ])
                ->rules(['nullable', 'string', 'max:50']),

            ImportColumn::make('cashbill_number')
                ->ignoreBlankState()
                ->guess([
                    'cashbill_number', 'cashbillnumber', 'cashbill', 'cash_bill',
                    'bill_number', 'billnumber', 'nota', 'nota_number'
                ])
                ->rules(['nullable', 'string', 'max:50']),

            ImportColumn::make('retailer_code')
                ->requiredMapping()
                ->guess([
                    'retailer_code', 'retailer', 'customer_code', 'retailercode',
                    'customercode', 'cust_code', 'custcode', 'kode_pelanggan',
                    'kode_toko', 'toko', 'outlet_code', 'outletcode'
                ])
                ->rules(['required', 'string', 'max:50']),

            ImportColumn::make('sales_representative_code')
                ->ignoreBlankState()
                ->guess([
                    'sales_representative_code', 'sr_code', 'salesman', 'srcode',
                    'salesrepresentativecode', 'sales_rep', 'salesrep',
                    'salesman_code', 'salesmancode', 'kode_salesman'
                ])
                ->rules(['nullable', 'string', 'max:50']),

            // CSV column: date -> order_date
            ImportColumn::make('order_date')
                ->requiredMapping()
                ->guess([
                    'date', 'order_date', 'so_date', 'tanggal', 'orderdate',
                    'sodate', 'tanggal_order', 'tgl_order', 'tglorder',
                    'transaction_date', 'transactiondate', 'trans_date'
                ])
                ->rules(['required'])
                ->castStateUsing(function (?string $state): ?string {
                    if (empty($state)) {
                        return now()->format('Y-m-d');
                    }
                    $state = trim($state);
                    // Try DD/MM/YYYY format first (Indonesian format)
                    try {
                        return Carbon::createFromFormat('d/m/Y', $state)->format('Y-m-d');
                    } catch (\Exception $e) {
                        // Try DD/MM/YYYY H.i format
                        try {
                            return Carbon::createFromFormat('d/m/Y H.i', $state)->format('Y-m-d');
                        } catch (\Exception $e2) {
                            // Fallback to Carbon::parse
                            try {
                                return Carbon::parse($state)->format('Y-m-d');
                            } catch (\Exception $e3) {
                                return now()->format('Y-m-d');
                            }
                        }
                    }
                }),

            ImportColumn::make('terms')
                ->requiredMapping()
                ->guess([
                    'terms', 'payment_terms', 'term', 'paymentterms',
                    'jatuh_tempo', 'top', 'term_of_payment', 'termofpayment',
                    'credit_term', 'creditterm', 'tenor'
                ])
                ->rules(['required'])
                ->castStateUsing(fn (?string $state): int => (int) ($state ?? 0)),

            ImportColumn::make('remarks')
                ->ignoreBlankState()
                ->guess([
                    'remarks', 'remark', 'notes', 'catatan', 'note',
                    'keterangan', 'description', 'desc', 'memo', 'comment'
                ])
                ->rules(['nullable', 'string']),

            ImportColumn::make('billing_retailer_code')
                ->ignoreBlankState()
                ->guess([
                    'billing_retailer_code', 'billingretailercode', 'billing_code',
                    'billingcode', 'bill_to', 'billto', 'bill_retailer'
                ])
                ->rules(['nullable', 'string', 'max:50']),

            ImportColumn::make('invoice_discount')
                ->ignoreBlankState()
                ->guess([
                    'invoice_discount', 'discount', 'invoicediscount', 'diskon',
                    'disc', 'potongan', 'header_discount', 'headerdiscount'
                ])
                ->rules(['nullable'])
                ->castStateUsing(fn (?string $state): float => self::parseNumericValue($state)),

            ImportColumn::make('line_count')
                ->requiredMapping()
                ->guess([
                    'line_count', 'total_lines', 'lines', 'linecount', 'totallines',
                    'jumlah_baris', 'item_count', 'itemcount', 'total_item'
                ])
                ->rules(['required'])
                ->castStateUsing(fn (?string $state): int => (int) ($state ?? 0)),

            ImportColumn::make('net_value')
                ->requiredMapping()
                ->guess([
                    'net_value', 'total', 'amount', 'nilai', 'netvalue',
                    'grand_total', 'grandtotal', 'total_amount', 'totalamount',
                    'netto', 'nilai_netto', 'order_total', 'ordertotal'
                ])
                ->rules(['required'])
                ->castStateUsing(fn (?string $state): float => self::parseNumericValue($state)),

            // CSV column: status -> vendor_status
            ImportColumn::make('vendor_status')
                ->requiredMapping()
                ->guess([
                    'status', 'vendor_status', 'order_status', 'vendorstatus',
                    'orderstatus', 'so_status', 'sostatus', 'state'
                ])
                ->rules(['required', 'string', 'max:50']),

            // CSV column: last_updated_at -> vendor_last_updated_at
            ImportColumn::make('vendor_last_updated_at')
                ->ignoreBlankState()
                ->guess([
                    'last_updated_at', 'updated_at', 'last_update', 'lastupdatedat',
                    'updatedat', 'lastupdate', 'tanggal_update', 'modified_at',
                    'modifiedat', 'modified', 'changed_at', 'timestamp'
                ])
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
     * Parse numeric value from CSV
     * CSV Format menggunakan KOMA sebagai thousand separator (6,790 = 6790)
     * BUKAN decimal separator (6,790 ≠ 6.79)
     */
    protected static function parseNumericValue(?string $state): float
    {
        if ($state === null || trim($state) === '') {
            return 0.0;
        }

        $value = trim($state);
        
        // Remove quotes if any (from CSV parsing)
        $value = trim($value, '"\' ');
        $value = trim($value);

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
     * Resolve record - update or create based on user + sales_order_number
     */
    public function resolveRecord(): ?VendorSalesOrderH
    {
        $userId = Auth::id();
        $soNumber = trim($this->data['sales_order_number'] ?? '');

        // Validasi: tidak boleh null, kosong, "0", atau mengandung spasi
        if (empty($soNumber) || $soNumber === '0' || preg_match('/\s/', $soNumber)) {
            Log::warning('VendorSalesOrderH: SO Number tidak valid (kosong, 0, atau ada spasi)', [
                'raw_value' => $this->data['sales_order_number'] ?? 'NULL',
            ]);
            return null;
        }

        return VendorSalesOrderH::firstOrNew([
            'user_id' => $userId,
            'sales_order_number' => $soNumber,
        ]);
    }

    /**
     * Before save - add user_id and upload tracking
     */
    protected function beforeSave(): void
    {
        $this->record->user_id = Auth::id();
        $this->record->uploaded_at = now();
        
        // Generate upload batch if not exists
        if (empty($this->record->upload_batch)) {
            $this->record->upload_batch = 'BATCH-' . now()->format('YmdHis') . '-' . Auth::id();
        }

        // Set import filename for tracking
        if (empty($this->record->import_filename) && $this->import) {
            $this->record->import_filename = $this->import->file_name;
        }

        // Set default payment_method berdasarkan terms jika belum ada
        if ($this->record->payment_method === null) {
            $terms = $this->record->terms ?? 0;
            $this->record->payment_method = $terms == 0 ? '0' : '1';
        }

        // Set rec_areacode dan rec_comcode dari options yang dipilih saat import
        $areaCode = $this->options['rec_areacode'] ?? null;
        if ($areaCode && empty($this->record->rec_areacode)) {
            $this->record->rec_areacode = $areaCode;
            
            // Lookup cab_desc dari ms_cabang
            try {
                $cabang = \App\Models\SqlServer\MsCabang::where('cab_code', $areaCode)->first();
                if ($cabang) {
                    $this->record->rec_comcode = $cabang->cab_desc;
                }
            } catch (\Throwable $e) {
                Log::warning("Failed to lookup cabang for area: {$areaCode}", ['error' => $e->getMessage()]);
            }
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import Vendor Sales Order Header selesai. ' . number_format($import->successful_rows) . ' baris berhasil diimport.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . number_format($failedRowsCount) . ' baris gagal.';
        }

        return $body;
    }
}
