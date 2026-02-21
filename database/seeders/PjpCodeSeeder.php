<?php

namespace Database\Seeders;

use App\Models\PjpCode;
use Illuminate\Database\Seeder;

class PjpCodeSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * PJP Code System:
     * - B[X][Y]: Biweekly (2x sebulan)
     *   - X: 1=Minggu Ganjil (1,3), 2=Minggu Genap (2,4)
     *   - Y: 1=Senin, 2=Selasa, ..., 6=Sabtu
     * - W[Y]: Weekly (4x sebulan)
     *   - Y: 1=Senin, 2=Selasa, ..., 6=Sabtu
     */
    public function run(): void
    {
        $dayNames = [
            1 => 'Senin',
            2 => 'Selasa',
            3 => 'Rabu',
            4 => 'Kamis',
            5 => 'Jumat',
            6 => 'Sabtu',
        ];

        $codes = [];

        // Biweekly - Odd Week (B1x) - Minggu Ganjil (1, 3)
        for ($day = 1; $day <= 6; $day++) {
            $codes[] = [
                'code' => "B1{$day}",
                'frequency_type' => 'biweekly',
                'week_type' => 'odd',
                'day_of_week' => $day,
                'description' => "Minggu Ganjil - {$dayNames[$day]}",
                'day_name' => $dayNames[$day],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Biweekly - Even Week (B2x) - Minggu Genap (2, 4)
        for ($day = 1; $day <= 6; $day++) {
            $codes[] = [
                'code' => "B2{$day}",
                'frequency_type' => 'biweekly',
                'week_type' => 'even',
                'day_of_week' => $day,
                'description' => "Minggu Genap - {$dayNames[$day]}",
                'day_name' => $dayNames[$day],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Weekly (Wx) - Setiap Minggu
        for ($day = 1; $day <= 6; $day++) {
            $codes[] = [
                'code' => "W{$day}",
                'frequency_type' => 'weekly',
                'week_type' => 'all',
                'day_of_week' => $day,
                'description' => "Setiap {$dayNames[$day]}",
                'day_name' => $dayNames[$day],
                'is_active' => true,
                'created_at' => now(),
                'updated_at' => now(),
            ];
        }

        // Insert or update
        foreach ($codes as $code) {
            PjpCode::updateOrCreate(
                ['code' => $code['code']],
                $code
            );
        }

        $this->command->info('✅ 18 PJP codes seeded successfully!');
        $this->command->table(
            ['Code', 'Type', 'Week', 'Day', 'Description'],
            collect($codes)->map(fn($c) => [
                $c['code'],
                $c['frequency_type'],
                $c['week_type'],
                $c['day_name'],
                $c['description'],
            ])->toArray()
        );
    }
}
