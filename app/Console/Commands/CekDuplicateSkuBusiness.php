<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class CekDuplicateSkuBusiness extends Command
{
    protected $signature = 'sku:cek-duplicate-business';
    protected $description = 'Cek duplicate SKU tanpa filter Business, tampilkan detail lengkap';

    public function handle()
    {
        $connection = DB::connection('sqlsrv_tgu');

        // 1️⃣ Ambil SKU duplicate (TANPA Business sebagai filter)
        $duplicates = $connection
            ->table('tgu_ms_product_Business')
            ->select(
                'SKU_Business',
                'SKU_description',
                DB::raw('COUNT(*) as total')
            )
            ->groupBy('SKU_Business', 'SKU_description')
            ->havingRaw('COUNT(*) > 1')
            ->orderBy('total', 'desc')
            ->get();

        $timestamp = now()->format('Ymd_His');
        $fileName = base_path("duplicate_sku_business_detail_{$timestamp}.txt");

        $lines   = [];
        $lines[] = "DUPLICATE SKU BUSINESS REPORT (CROSS BUSINESS)";
        $lines[] = "Generated at: " . now()->toDateTimeString();
        $lines[] = str_repeat('=', 120);

        if ($duplicates->isEmpty()) {
            $lines[] = "Tidak ada SKU duplicate.";
            file_put_contents($fileName, implode(PHP_EOL, $lines));

            $this->info('✅ Tidak ada duplicate.');
            $this->info("📄 File: {$fileName}");
            return Command::SUCCESS;
        }

        // 2️⃣ Loop per SKU duplicate
        foreach ($duplicates as $dup) {
            $lines[] = "";
            $lines[] = "SKU  : {$dup->SKU_Business}";
            $lines[] = "Nama : {$dup->SKU_description}";
            $lines[] = "Total: {$dup->total}";
            $lines[] = str_repeat('-', 120);

            // Header table detail
            $header = sprintf(
                "| %-20s | %-20s | %-40s | %-15s |",
                'Business',
                'SKU_Business',
                'SKU_description',
                'SKU_convertpcs'
            );

            $lines[] = $header;
            $lines[] = str_repeat('-', strlen($header));

            // 3️⃣ Ambil DETAIL lintas Business
            $details = $connection
                ->table('tgu_ms_product_Business')
                ->where('SKU_Business', $dup->SKU_Business)
                ->where('SKU_description', $dup->SKU_description)
                ->orderBy('Business')
                ->get([
                    'Business',
                    'SKU_Business',
                    'SKU_description',
                    'SKU_convertpcs',
                ]);

            foreach ($details as $row) {
                $lines[] = sprintf(
                    "| %-20s | %-20s | %-40s | %-15s |",
                    $row->Business,
                    $row->SKU_Business,
                    $row->SKU_description,
                    $row->SKU_convertpcs ?? '-'
                );
            }

            $lines[] = str_repeat('-', 120);

            // Output ringkas ke terminal
            $this->line("SKU {$dup->SKU_Business} ({$dup->total})");
        }

        file_put_contents($fileName, implode(PHP_EOL, $lines));

        $this->info("");
        $this->info("Detail duplicate disimpan di ROOT:");
        $this->info($fileName);

        return Command::SUCCESS;
    }
}
