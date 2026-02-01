<?php

namespace App\Console\Commands;

use App\Jobs\WarmStockDashboardCache;
use Illuminate\Console\Command;

/**
 * Command to warm Stock Dashboard cache
 * Can be scheduled via Laravel's task scheduler
 */
class WarmStockDashboardCacheCommand extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'stock:warm-cache 
                            {--warehouse= : Specific warehouse to warm (default: all TGU)}
                            {--area= : Specific area to warm (default: all)}
                            {--sync : Run synchronously instead of queuing}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Warm the Stock Dashboard cache to improve loading performance';

    /**
     * Execute the console command.
     */
    public function handle(): int
    {
        $warehouse = $this->option('warehouse');
        $area = $this->option('area') ?? '';
        $sync = $this->option('sync');

        if ($warehouse) {
            // Warm specific warehouse
            $this->info("Warming cache for warehouse: {$warehouse}");
            
            if ($sync) {
                $job = new WarmStockDashboardCache($warehouse, $area);
                $job->handle();
                $this->info('Cache warmed successfully (sync)');
            } else {
                WarmStockDashboardCache::dispatch($warehouse, $area);
                $this->info('Cache warming job queued');
            }
        } else {
            // Warm all warehouses
            $this->info('Warming cache for all TGU warehouses...');
            
            $warehouses = ['TGU SUNTER', 'TGU CAKUNG', 'TGU TANGERANG'];
            
            foreach ($warehouses as $wh) {
                if ($sync) {
                    $this->info("  Processing: {$wh}");
                    $job = new WarmStockDashboardCache($wh, $area);
                    $job->handle();
                } else {
                    WarmStockDashboardCache::dispatch($wh, $area);
                }
            }
            
            if ($sync) {
                $this->info('All caches warmed successfully (sync)');
            } else {
                $this->info('Cache warming jobs queued for all warehouses');
            }
        }

        return Command::SUCCESS;
    }
}
