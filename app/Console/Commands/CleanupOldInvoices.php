<?php

namespace App\Console\Commands;

use App\Models\SalesInvoiceDetail;
use App\Models\SalesInvoiceHead;
use Carbon\Carbon;
use Illuminate\Console\Command;

class CleanupOldInvoices extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'invoices:cleanup 
                            {--dry-run : Preview data yang akan dihapus tanpa menghapus}
                            {--months=1 : Jumlah bulan data yang akan dijaga (default: 1)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Hapus invoice yang sudah terarsip (sent) dan lebih dari 1 bulan sejak import';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $dryRun = $this->option('dry-run');
        $months = (int) $this->option('months');
        $cutoffDate = Carbon::now()->subMonths($months);

        $this->info("=== Invoice Cleanup Command ===");
        $this->info("Cutoff Date: {$cutoffDate->toDateTimeString()}");
        $this->info("Mode: " . ($dryRun ? 'DRY RUN (preview only)' : 'LIVE (will delete)'));
        $this->newLine();

        // Query untuk heads yang akan dihapus
        $headsQuery = SalesInvoiceHead::where('upload_status', 'sent')
            ->where('created_at', '<', $cutoffDate);

        $headsCount = $headsQuery->count();

        // Query untuk details yang terkait (matching invoice_number dan user_id)
        $detailsQuery = SalesInvoiceDetail::whereIn('invoice_number', function ($query) use ($cutoffDate) {
            $query->select('invoice_number')
                ->from('sales_invoice_heads')
                ->where('upload_status', 'sent')
                ->where('created_at', '<', $cutoffDate);
        })->whereIn('user_id', function ($query) use ($cutoffDate) {
            $query->select('user_id')
                ->from('sales_invoice_heads')
                ->where('upload_status', 'sent')
                ->where('created_at', '<', $cutoffDate);
        });

        $detailsCount = $detailsQuery->count();

        if ($headsCount === 0) {
            $this->info("✓ Tidak ada invoice yang perlu dihapus.");
            return Command::SUCCESS;
        }

        // Show preview
        $this->warn("Data yang akan dihapus:");
        $this->table(
            ['Tipe', 'Jumlah'],
            [
                ['Invoice Heads', $headsCount],
                ['Invoice Details', $detailsCount],
            ]
        );

        // Show sample data
        $sampleHeads = $headsQuery->take(5)->get(['invoice_number', 'retailer_name', 'created_at', 'uploaded_at']);
        if ($sampleHeads->isNotEmpty()) {
            $this->newLine();
            $this->info("Sample invoice yang akan dihapus:");
            $this->table(
                ['Invoice Number', 'Retailer', 'Created At', 'Uploaded At'],
                $sampleHeads->map(fn ($h) => [
                    $h->invoice_number,
                    substr($h->retailer_name ?? '-', 0, 20),
                    $h->created_at?->toDateTimeString() ?? '-',
                    $h->uploaded_at?->toDateTimeString() ?? '-',
                ])->toArray()
            );
        }

        if ($dryRun) {
            $this->newLine();
            $this->info("[DRY RUN] Tidak ada data yang dihapus.");
            $this->info("Jalankan tanpa --dry-run untuk menghapus data sesungguhnya.");
            return Command::SUCCESS;
        }

        // Confirm before delete (if running interactively)
        if (!$this->confirm('Apakah Anda yakin ingin menghapus data tersebut?', true)) {
            $this->info("Dibatalkan.");
            return Command::SUCCESS;
        }

        // Execute deletion
        $this->info("Menghapus data...");

        // Delete details first (due to FK constraint)
        $deletedDetails = $detailsQuery->forceDelete();
        $this->info("✓ Deleted {$deletedDetails} invoice details");

        // Then delete heads
        $deletedHeads = $headsQuery->forceDelete();
        $this->info("✓ Deleted {$deletedHeads} invoice heads");

        $this->newLine();
        $this->info("=== Cleanup Complete ===");
        $this->info("Total deleted: {$deletedHeads} heads, {$deletedDetails} details");

        return Command::SUCCESS;
    }
}
