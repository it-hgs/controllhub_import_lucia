<?php

namespace App\Jobs;

use App\Models\SoInvoiceH;
use App\Services\SoInvoiceRcmSyncService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;

class SyncInvoiceToRcmJob implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;
    public $timeout = 300; // 5 minutes
    public $backoff = [60, 300, 900]; // 1min, 5min, 15min

    /**
     * Create a new job instance.
     */
    public function __construct(
        public SoInvoiceH $invoice
    ) {
        $this->onQueue('invoice-sync');
    }

    /**
     * Execute the job.
     */
    public function handle(SoInvoiceRcmSyncService $syncService): void
    {
        Log::info("[JOB] SyncInvoiceToRcmJob started", [
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'attempt' => $this->attempts(),
        ]);

        $result = $syncService->syncInvoice($this->invoice);

        if (!$result['success']) {
            Log::error("[JOB] SyncInvoiceToRcmJob failed", [
                'invoice_number' => $this->invoice->invoice_number,
                'message' => $result['message'],
                'attempt' => $this->attempts(),
            ]);

            // Will auto-retry based on $tries
            throw new \Exception($result['message']);
        }

        Log::info("[JOB] SyncInvoiceToRcmJob completed", [
            'invoice_number' => $this->invoice->invoice_number,
            'reference' => $result['reference'],
        ]);
    }

    /**
     * Handle a job failure.
     */
    public function failed(\Throwable $exception): void
    {
        Log::error("[JOB] SyncInvoiceToRcmJob final failure", [
            'invoice_id' => $this->invoice->id,
            'invoice_number' => $this->invoice->invoice_number,
            'error' => $exception->getMessage(),
            'attempts' => $this->attempts(),
        ]);

        // Update invoice to FAILED status if not already
        if ($this->invoice->sync_status !== 'FAILED') {
            $this->invoice->update([
                'sync_status' => 'FAILED',
                'sync_message' => "Job failed after {$this->tries} attempts: {$exception->getMessage()}",
            ]);
        }
    }
}
