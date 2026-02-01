<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Artisan;

class ClearAllCommand extends Command
{
    protected $signature = 'system:clear-all';
    protected $description = 'Membersihkan semua cache sistem Laravel';

    public function handle()
    {
        $this->info('🧹 Membersihkan semua cache sistem...');
        $this->newLine();

        $commands = [
            'cache:clear' => 'Application cache',
            'config:clear' => 'Configuration cache',
            'route:clear' => 'Route cache',
            'view:clear' => 'Compiled views',
            'event:clear' => 'Cached events',
            'optimize:clear' => 'Optimization cache',
        ];

        foreach ($commands as $command => $description) {
            try {
                $this->comment("  → Clearing {$description}...");
                Artisan::call($command);
                $this->line("    ✔ Done");
            } catch (\Throwable $e) {
                $this->error("    ✖ Failed: {$e->getMessage()}");
            }
        }

        $this->newLine();
        $this->info('✔ Semua cache berhasil dibersihkan!');
        
        return Command::SUCCESS;
    }
}
