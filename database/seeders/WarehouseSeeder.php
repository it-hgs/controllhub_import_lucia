<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class WarehouseSeeder extends Seeder
{
    /**
     * Seed the initial warehouse data.
     * Maps RCM rec_comcode values to logical warehouses.
     */
    public function run(): void
    {
        $warehouses = [
            [
                'code' => 'TGU-CIRACAS',
                'name' => 'TGU Ciracas',
                'rcm_codes' => json_encode(['TGU CIRACAS', 'TGU CIRACAS-']),
                'type' => 'main',
                'city' => 'Jakarta Timur',
                'address' => 'Ciracas, Jakarta Timur',
                'is_active' => true,
            ],
            [
                'code' => 'TGU-SUNTER',
                'name' => 'TGU Sunter',
                'rcm_codes' => json_encode([
                    'TGU SUNTER',
                    'TGU SUNTER 008',
                    'TGU SUNTER-',
                    'TGU SUNTER 008-',
                    'TGU SUNTER 008x',
                    'TGU SUNTER_'
                ]),
                'type' => 'main',
                'city' => 'Jakarta Utara',
                'address' => 'Sunter, Jakarta Utara',
                'is_active' => true,
            ],
            [
                'code' => 'TGU-BANDUNG-BL',
                'name' => 'TGU Bandung Bukalapak',
                'rcm_codes' => json_encode([
                    'TGU BANDUNG-BUKALAPAK',
                    'TGU BANDUNG007-BUKALAPAK',
                    'TGU BANDNUNG-BUKALAPAK', // typo in RCM
                    'TGU BANDUNG007-BUKALAPAK-',
                    'TGU BUKALAPAK-BANDUNG',
                    'xTGU BANDUNG007-BUKALAPAK'
                ]),
                'type' => 'main',
                'city' => 'Bandung',
                'address' => 'Bandung, Jawa Barat',
                'is_active' => true,
            ],
            [
                'code' => 'TGU-JONGGOL',
                'name' => 'TGU Jonggol',
                'rcm_codes' => json_encode(['TGU JONGGOL', 'TGU JONGGOL-']),
                'type' => 'main',
                'city' => 'Bogor',
                'address' => 'Jonggol, Bogor',
                'is_active' => true,
            ],
            [
                'code' => 'TGU-AGRIAKU',
                'name' => 'TGU Bandung Agriaku',
                'rcm_codes' => json_encode(['TGU BANDUNG AGRIAKU']),
                'type' => 'main',
                'city' => 'Bandung',
                'address' => 'Bandung, Jawa Barat',
                'is_active' => true,
            ],
            [
                'code' => 'TGU-TANGERANG',
                'name' => 'TGU Tangerang',
                'rcm_codes' => json_encode(['TGU TANGERANG']),
                'type' => 'main',
                'city' => 'Tangerang',
                'address' => 'Tangerang, Banten',
                'is_active' => true,
            ],
            [
                'code' => 'TGU-PERMATA',
                'name' => 'TGU Permata',
                'rcm_codes' => json_encode(['TGU PERMATA']),
                'type' => 'transit',
                'city' => 'Jakarta',
                'address' => null,
                'is_active' => true,
            ],
            [
                'code' => 'TGU-LEGACY',
                'name' => 'TGU Legacy (Old Codes)',
                'rcm_codes' => json_encode(['TGU0002', 'TGU0003']),
                'type' => 'transit',
                'city' => null,
                'address' => null,
                'is_active' => false, // Inactive, for historical data only
            ],
        ];

        foreach ($warehouses as $warehouse) {
            DB::table('warehouses')->updateOrInsert(
                ['code' => $warehouse['code']],
                array_merge($warehouse, [
                    'created_at' => now(),
                    'updated_at' => now(),
                ])
            );
        }

        $this->command->info('Warehouses seeded successfully: ' . count($warehouses) . ' records');
    }
}
