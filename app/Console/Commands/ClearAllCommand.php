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
        $this->info('Membersihkan cache...');

        Artisan::call('cache:clear');
        Artisan::call('config:clear');
        Artisan::call('route:clear');
        Artisan::call('view:clear');
        Artisan::call('optimize:clear');

        $this->info('✔ Semua cache berhasil dibersihkan!');
    }
}
