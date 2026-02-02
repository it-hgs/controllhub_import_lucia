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
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('order_amt')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('confirmed_quantity')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('confirmed_amt')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('picked_quantity')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('picked_amt')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('packed_quantity')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('packed_amt')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('delivered_quantity')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'integer']),

            ImportColumn::make('invoice_amt')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('sales_before_tax_amt')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('tax_amt')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric']),

            ImportColumn::make('category')
                ->requiredMapping()
                ->rules(['nullable', 'max:50']),

            ImportColumn::make('invoice_discount')
                ->requiredMapping()
                ->numeric()
                ->rules(['nullable', 'numeric'])
                ->castStateUsing(fn(?string $state): float => empty($state) ? 0 : (float) $state),

            ImportColumn::make('so_status')
                ->requiredMapping()
                ->rules(['nullable', 'max:50']),
        ];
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
     * - Check retailer_code ke SQL Server (optional)
     */
    public function mutateRecordData(array $data): array
    {
        // Default upload status
        $data['upload_status'] = 'pending';

        $userId = $this->options['user_id'] ?? auth()->id();
        $data['user_id'] = $userId;

        // Set area from import options - try multiple possible keys
        $areaCode = $this->options['rec_areacode']
            ?? $this->options['data']['rec_areacode']
            ?? null;

        if (!empty($areaCode)) {
            $data['rec_areacode'] = $areaCode;
        }

        // Cek retailer_code ke SQL Server (optional, for future validation)

        if (!empty($data['retailer_code'])) {
            try {
                $exists = DB::connection('sqlsrv_tgu')
                    ->table('tgu_ms_retailer')
                    ->where('code', $data['retailer_code'])
                    ->exists();

                $data['is_retailer_valid'] = $exists;
                if (!$exists) {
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
