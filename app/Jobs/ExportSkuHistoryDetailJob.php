<?php

namespace App\Jobs;

use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Filament\Notifications\Notification;
use Illuminate\Support\Facades\Log;

class ExportSkuHistoryDetailJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $timeout = 1800; // 30 menit timeout untuk data besar
    public $tries = 3; // Retry 3x kalau gagal

    /**
     * Create a new job instance.
     */
    public function __construct(
        protected ?string $dateFrom,
        protected ?string $dateUntil,
        protected int $userId,
        protected string $filename,
        protected string $exportKey = ''
    ) {
        //
    }

    /**
     * Execute the job.
     */
    public function handle(): void
    {
        try {
            // Ambil user untuk notification
            $user = User::find($this->userId);
            
            if (!$user) {
                return;
            }

            // Update progress: Starting
            $this->updateProgress(0, 'Memulai export...');

            // Buat temporary file untuk CSV
            $tempFile = tmpfile();
            $tempPath = stream_get_meta_data($tempFile)['uri'];
            
            $handle = fopen($tempPath, 'w');
            
            // CSV Header
            fputcsv($handle, [
                'Inv Out Code',
                'BKB Code',
                'Dispatch Code',
                'Invoice Number',
                'SKU',
                'Description',
                'Qty',
                'Unit',
                'Harga Jual Invoice',
                'Harga Beli Master',
                'Total Jual (Invoice)',
                'Total Beli (Master)',
                'Margin %'
            ]);

            $this->updateProgress(5, 'Mengambil data dari database...');

            // Query langsung dengan chunk untuk memory efficiency
            $query = DB::connection('sqlsrv_tgu')
                ->table('TGU_tr_inv_out_h as bkb')
                ->leftJoin('tgu_pickinglist_rack_h as pl', 'bkb.BKB_code', '=', 'pl.pl_rack_code')
                ->leftJoin('TGU_dispatch_h as dsp', 'pl.pl_dispaching_h', '=', 'dsp.Dpcth_code_h')
                ->leftJoin('tgu_tr_invoice_h_import as inv', 'dsp.Dpcth_SO', '=', 'inv.invoice_number')
                ->leftJoin('tgu_tr_invoice_d_import as invd', 'inv.invoice_number', '=', 'invd.invoice_number')
                ->leftJoin('tgu_ms_product_Business as prod', 'invd.distributor_stock_keeping_unit', '=', 'prod.SKU_Business')
                ->select([
                    'bkb.inv_out_code',
                    'bkb.BKB_code',
                    'dsp.Dpcth_code_h',
                    'inv.invoice_number',
                    'invd.distributor_stock_keeping_unit as sku',
                    'prod.SKU_description as description',
                    'invd.unit_quantity as qty',
                    'invd.unit',
                    'invd.unit_price as unit_price_invoice',
                    'prod.SKU_Hargabeli_pcs as harga_beli_master',
                    'invd.net_value as net_value'
                ])
                ->whereNotNull('bkb.inv_out_code')
                ->distinct();

            // Filter by date if provided
            if ($this->dateFrom) {
                $query->where('bkb.rec_dateupdate', '>=', $this->dateFrom);
            }
            if ($this->dateUntil) {
                $query->where('bkb.rec_dateupdate', '<=', $this->dateUntil);
            }

            // Get total count for progress calculation
            $totalCount = $query->count();
            $processedCount = 0;

            $this->updateProgress(10, "Memproses {$totalCount} baris data...");

            $totalRows = 0;

            // Process data in chunks of 500 records
            $query->orderBy('bkb.inv_out_code')
                ->chunk(500, function ($records) use ($handle, &$totalRows, &$processedCount, $totalCount) {
                    foreach ($records as $row) {
                        $unitPriceInvoice = (float) ($row->unit_price_invoice ?? 0);
                        $hargaBeliMaster = (float) ($row->harga_beli_master ?? 0);
                        $qty = (float) ($row->qty ?? 0);
                        $netValue = (float) ($row->net_value ?? 0);
                        
                        $totalHargaBeli = $hargaBeliMaster * $qty;
                        
                        $margin = null;
                        if ($netValue > 0 && $totalHargaBeli > 0) {
                            $margin = 100 - (($totalHargaBeli / $netValue) * 100);
                        }
                        
                        fputcsv($handle, [
                            $row->inv_out_code ?? '',
                            $row->BKB_code ?? '',
                            $row->Dpcth_code_h ?? '',
                            $row->invoice_number ?? '',
                            $row->sku ?? '',
                            $row->description ?? '',
                            $row->qty ?? '',
                            $row->unit ?? '',
                            $unitPriceInvoice,
                            $hargaBeliMaster,
                            $netValue,
                            $totalHargaBeli,
                            $margin !== null ? round($margin, 2) : ''
                        ]);
                        
                        $totalRows++;
                        $processedCount++;
                    }
                    
                    // Update progress: 10% to 80% during processing
                    $progress = 10 + (($processedCount / $totalCount) * 70);
                    $this->updateProgress((int) $progress, "Memproses baris {$processedCount} dari {$totalCount}...");
                });

            fclose($handle);

            $this->updateProgress(85, 'Menyimpan file...');

            // Simpan ke storage
            $filePath = 'exports/sku-history/' . $this->filename;
            Storage::disk('public')->put($filePath, file_get_contents($tempPath));
            
            // Cleanup temp file
            @unlink($tempPath);

            $this->updateProgress(95, 'Menyelesaikan...');

            // Kirim notification sukses dengan download link
            $fileUrl = Storage::disk('public')->url($filePath);
            Notification::make()
                ->title('✅ Export CSV Berhasil!')
                ->body("File berhasil dibuat dengan {$totalRows} baris data.")
                ->success()
                ->send();

            $this->updateProgress(100, 'Selesai!', 'completed');

        } catch (\Exception $e) {
            // Update progress dengan error
            $this->updateProgress(0, 'Error: ' . $e->getMessage(), 'failed');
            
            // Log error
            Log::error('Export SKU History Failed: ' . $e->getMessage(), [
                'user_id' => $this->userId,
                'filename' => $this->filename,
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    protected function updateProgress(int $progress, string $message, string $status = 'processing')
    {
        if (!$this->exportKey) {
            return;
        }

        Cache::put($this->exportKey, [
            'progress' => $progress,
            'message' => $message,
            'status' => $status
        ], now()->addHours(1));
    }
}
