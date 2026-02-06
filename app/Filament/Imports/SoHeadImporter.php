<?php

namespace App\Filament\Imports;

use App\Models\SoHead;
use Carbon\Carbon;
use Filament\Actions\Imports\ImportColumn;
use Filament\Actions\Imports\Importer;
use Filament\Actions\Imports\Models\Import;
use Filament\Forms\Components\Select;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Number;

class SoHeadImporter extends Importer
{
    protected static ?string $model = SoHead::class;

    /**
     * Job retry timeout untuk VPS kecil
     */
    public function getJobRetryUntil(): ?\Carbon\CarbonInterface
    {
        return now()->addMinutes(30);
    }

    /**
     * Queue connection untuk import jobs
     * Menggunakan 'database' connection
     */
    public function getJobConnection(): ?string
    {
        return 'database';
    }

    /**
     * Set CSV delimiter - support both comma and semicolon
     * Filament akan auto-detect, tapi kita override untuk memastikan
     */
    public static function getCsvDelimiters(): array
    {
        return [',', ';', "\t"]; // Comma, Semicolon, Tab
    }

    // Queue name dihapus agar pakai 'default' queue
    // Sekarang cukup jalankan: php artisan queue:work
    // public function getJobQueue(): ?string
    // {
    //     return 'imports';
    // }

    /**
     * Additional form fields for import modal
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
                ->helperText('Area akan digunakan untuk validasi stok SKU'),
        ];
    }

    public static function getColumns(): array
    {
        return [
            ImportColumn::make('so_date')
                ->requiredMapping()
                ->rules(['nullable'])
                ->castStateUsing(function (?string $state): ?string {
                    if (empty($state)) {
                        return null;
                    }

                    try {
                        // Try parsing dd/mm/yyyy format first
                        return Carbon::createFromFormat('d/m/Y', trim($state))->format('Y-m-d');
                    } catch (\Exception $e) {
                        try {
                            // Try standard parsing
                            return Carbon::parse($state)->format('Y-m-d');
                        } catch (\Exception $e2) {
                            return null;
                        }
                    }
                }),

            ImportColumn::make('so_number')
                ->requiredMapping()
                ->rules(['required', 'max:100']),

            ImportColumn::make('retailer_code')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('business_name')
                ->requiredMapping()
                ->rules(['nullable', 'max:255']),

            ImportColumn::make('cat1')
                ->requiredMapping()
                ->rules(['nullable', 'max:20']),

            ImportColumn::make('cat2')
                ->requiredMapping()
                ->rules(['nullable', 'max:20']),

            ImportColumn::make('route')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('name')
                ->requiredMapping()
                ->rules(['nullable', 'max:255']),

            ImportColumn::make('sr_code')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('sr_name')
                ->requiredMapping()
                ->rules(['nullable', 'max:255']),

            ImportColumn::make('product_business_group')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('principal_stock_keeping_unit')
                ->requiredMapping()
                ->rules(['nullable', 'max:100']),

            ImportColumn::make('description')
                ->requiredMapping()
                ->rules(['nullable']),

            ImportColumn::make('order_quantity')
                ->requiredMapping()
                ->rules(['nullable', 'integer'])
                ->castStateUsing(fn(?string $state): ?int => self::parseNumericValue($state, true)),

            ImportColumn::make('order_amt')
                ->requiredMapping()
                ->rules(['nullable', 'numeric'])
                ->castStateUsing(fn(?string $state): ?float => self::parseNumericValue($state)),

            ImportColumn::make('confirmed_quantity')
                ->requiredMapping()
                ->rules(['nullable', 'integer'])
                ->castStateUsing(fn(?string $state): ?int => self::parseNumericValue($state, true)),

            ImportColumn::make('confirmed_amt')
                ->requiredMapping()
                ->rules(['nullable', 'numeric'])
                ->castStateUsing(fn(?string $state): ?float => self::parseNumericValue($state)),

            ImportColumn::make('picked_quantity')
                ->requiredMapping()
                ->rules(['nullable', 'integer'])
                ->castStateUsing(fn(?string $state): ?int => self::parseNumericValue($state, true)),

            ImportColumn::make('picked_amt')
                ->requiredMapping()
                ->rules(['nullable', 'numeric'])
                ->castStateUsing(fn(?string $state): ?float => self::parseNumericValue($state)),

            ImportColumn::make('packed_quantity')
                ->requiredMapping()
                ->rules(['nullable', 'integer'])
                ->castStateUsing(fn(?string $state): ?int => self::parseNumericValue($state, true)),

            ImportColumn::make('packed_amt')
                ->requiredMapping()
                ->rules(['nullable', 'numeric'])
                ->castStateUsing(fn(?string $state): ?float => self::parseNumericValue($state)),

            ImportColumn::make('delivered_quantity')
                ->requiredMapping()
                ->rules(['nullable', 'integer'])
                ->castStateUsing(fn(?string $state): ?int => self::parseNumericValue($state, true)),

            ImportColumn::make('invoice_amt')
                ->requiredMapping()
                ->rules(['nullable', 'numeric'])
                ->castStateUsing(fn(?string $state): ?float => self::parseNumericValue($state)),

            ImportColumn::make('sales_before_tax_amt')
                ->requiredMapping()
                ->rules(['nullable', 'numeric'])
                ->castStateUsing(fn(?string $state): ?float => self::parseNumericValue($state)),

            ImportColumn::make('tax_amt')
                ->requiredMapping()
                ->rules(['nullable', 'numeric'])
                ->castStateUsing(fn(?string $state): ?float => self::parseNumericValue($state)),

            ImportColumn::make('category')
                ->requiredMapping()
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('invoice_discount')
                ->requiredMapping()
                ->rules(['nullable', 'numeric'])
                ->castStateUsing(fn(?string $state): float => self::parseNumericValue($state) ?? 0),

            ImportColumn::make('so_status')
                ->requiredMapping()
                ->rules(['nullable', 'max:50']),
        ];
    }

    /**
     * Parse numeric value dari format Indonesia/Eropa (koma sebagai desimal)
     * Contoh: "9900,016003" → 9900.016003
     *         "138000,0001" → 138000.0001
     * 
     * @param string|null $state
     * @param bool $asInteger Jika true, return sebagai integer
     * @return float|int|null
     */
    protected static function parseNumericValue(?string $state, bool $asInteger = false): float|int|null
    {
        if ($state === null || $state === '') {
            return null;
        }

        $value = trim($state);
        
        // Jika value adalah "0" atau angka tanpa desimal
        if (is_numeric($value) && strpos($value, ',') === false) {
            $numericValue = (float) $value;
            return $asInteger ? (int) $numericValue : $numericValue;
        }
        
        // Jika tidak ada titik tapi ada koma, anggap koma sebagai desimal (format Indonesia/Eropa)
        if (strpos($value, '.') === false && strpos($value, ',') !== false) {
            // Ganti koma dengan titik
            $value = str_replace(',', '.', $value);
        } 
        // Jika ada keduanya, mungkin format 1.234.567,89 → hilangkan titik, ganti koma
        elseif (strpos($value, '.') !== false && strpos($value, ',') !== false) {
            // Cek posisi terakhir: jika koma di akhir = desimal separator
            $lastComma = strrpos($value, ',');
            $lastDot = strrpos($value, '.');
            
            if ($lastComma > $lastDot) {
                // Format: 1.234.567,89 (koma = desimal)
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                // Format: 1,234,567.89 (titik = desimal)
                $value = str_replace(',', '', $value);
            }
        }
        
        $numericValue = (float) $value;
        
        return $asInteger ? (int) $numericValue : $numericValue;
    }

    /**
     * Upsert berdasarkan so_number + user_id + principal_stock_keeping_unit
     */
    public function resolveRecord(): SoHead
    {
        $userId = $this->options['user_id'] ?? auth()->id();

        $head = SoHead::withTrashed()->firstOrNew([
            'so_number' => $this->data['so_number'] ?? null,
            'user_id' => $userId,
            'principal_stock_keeping_unit' => $this->data['principal_stock_keeping_unit'] ?? null,
        ]);

        if ($head->trashed()) {
            $head->restore();
        }

        // Ensure user_id is set if it was new
        if (!$head->user_id && $userId) {
            $head->user_id = $userId;
        }

        return $head;
    }

    /**
     * Mutasi data sebelum disimpan:
     * - Set default upload status
     * - Set default unit bisnis ke Heinz
     * - Check retailer_code ke SQL Server (optional)
     */
    public function mutateRecordData(array $data): array
    {
        // Default upload status
        $data['upload_status'] = 'pending';

        // Default unit bisnis ke Heinz
        $data['preferred_unit_bisnis'] = 'Heinz';

        $userId = $this->options['user_id'] ?? auth()->id();
        $data['user_id'] = $userId;

        // Set area from import options - try multiple possible keys
        $areaCode = $this->options['rec_areacode']
            ?? $this->options['data']['rec_areacode']
            ?? null;

        if (!empty($areaCode)) {
            $data['rec_areacode'] = $areaCode;
        }

        // Cek retailer_code ke SQL Server dan ambil payment_method dari master toko

        if (!empty($data['retailer_code'])) {
            try {
                $retailer = \App\Models\SqlServer\Retailer::where('code', $data['retailer_code'])->first();

                if ($retailer) {
                    $data['is_retailer_valid'] = true;
                    // Ambil payment method dari master toko (store_type: Cash atau Credit)
                    $data['payment_method'] = $retailer->store_type ?? 'Cash';
                } else {
                    $data['is_retailer_valid'] = false;
                    $data['upload_message'] = "Retailer code {$data['retailer_code']} tidak ditemukan di SQL Server.";
                }
            } catch (\Throwable $e) {
                // If SQL Server is down, don't crash the import, just log warning
                $data['is_retailer_valid'] = null;
                Log::warning("Gagal cek Retailer ke SQL Server: " . $e->getMessage());
            }
        }

        // Cek SKU ke SQL Server (optional, for future validation)
        if (!empty($data['principal_stock_keeping_unit'])) {
            try {
                $exists = DB::connection('sqlsrv_tgu')
                    ->table('tgu_ms_product')
                    ->where('principal_stock_keeping_unit', $data['principal_stock_keeping_unit'])
                    ->exists();

                $data['is_sku_valid'] = $exists;
                if (!$exists) {
                    $existingMsg = $data['upload_message'] ?? '';
                    $data['upload_message'] = trim($existingMsg . " SKU {$data['principal_stock_keeping_unit']} tidak ditemukan di SQL Server.");
                }
            } catch (\Throwable $e) {
                // If SQL Server is down, don't crash the import
                $data['is_sku_valid'] = null;
                Log::warning("Gagal cek SKU ke SQL Server: " . $e->getMessage());
            }
        }

        return $data;
    }

    /**
     * Set import_batch dan rec_areacode sebelum record disimpan
     */
    protected function beforeSave(): void
    {
        $batchTimestamp = $this->options['import_batch'] ?? now()->format('Ymd-His');
        $batchId = 'SO-' . $batchTimestamp;

        $this->record->import_batch = $batchId;

        // Set rec_areacode and rec_comcode from options
        if (!empty($this->options['rec_areacode'])) {
            $areaCode = $this->options['rec_areacode'];
            $this->record->rec_areacode = $areaCode;

            // Fetch rec_comcode (cab_desc) from SQL Server
            try {
                $cabang = \App\Models\SqlServer\MsCabang::where('cab_code', $areaCode)->first();
                if ($cabang) {
                    $this->record->rec_comcode = $cabang->cab_desc;
                }
            } catch (\Throwable $e) {
                // Ignore if SQL Server fails
            }
        }
    }

    public static function getCompletedNotificationBody(Import $import): string
    {
        $body = 'Import Sales Order selesai. ' . Number::format($import->successful_rows) . ' ' . str('baris')->plural($import->successful_rows) . ' berhasil diimport.';

        if ($failedRowsCount = $import->getFailedRowsCount()) {
            $body .= ' ' . Number::format($failedRowsCount) . ' ' . str('baris')->plural($failedRowsCount) . ' gagal diimport.';
        }

        return $body;
    }
}
