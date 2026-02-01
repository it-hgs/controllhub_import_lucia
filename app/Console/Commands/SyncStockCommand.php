<?php

namespace App\Console\Commands;

use App\Services\StockSyncService;
use Illuminate\Console\Command;

class SyncStockCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock:sync 
                            {--type=full : Sync type (full or incremental)}
                            {--force : Force sync even if another is running}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Synchronize stock data from RCM to local database';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $type = $this->option('type');

        $this->info('Starting stock sync...');
        $this->info("Type: {$type}");
        $this->newLine();

        try {
            $service = new StockSyncService();

            $this->info('Connecting to RCM...');
            
            $startTime = microtime(true);
            
            $log = $service->fullSync('cli');
            
            $duration = round(microtime(true) - $startTime, 2);

            $this->newLine();
            $this->info('✅ Sync completed successfully!');
            $this->newLine();

            $this->table(
                ['Metric', 'Value'],
                [
                    ['Status', $log->status],
                    ['Records Fetched', number_format($log->records_fetched)],
                    ['Records Created', number_format($log->records_created)],
                    ['Records Updated', number_format($log->records_updated)],
                    ['Records Skipped', number_format($log->records_skipped)],
                    ['Duration', "{$duration}s"],
                    ['Log ID', $log->id],
                ]
            );

            return Command::SUCCESS;
        } catch (\RuntimeException $e) {
            $this->error('⚠️ ' . $e->getMessage());
            
            if (!$this->option('force')) {
                $this->info('Use --force to override');
            }
            
            return Command::FAILURE;
        } catch (\Exception $e) {
            $this->error('❌ Sync failed: ' . $e->getMessage());
            $this->error($e->getTraceAsString());
            
            return Command::FAILURE;
        }
    }
}
