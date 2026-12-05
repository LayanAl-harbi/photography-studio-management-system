<?php

namespace Database\Seeders;

use App\Models\Availability;
use App\Models\Package;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            ['Portrait Photography',   'Individual photography sessions.',               150.00, 60],
            ['Family Photography',     'Photography sessions for families.',             200.00, 90],
            ['Graduation Photography', 'Graduation photography sessions for students.',  180.00, 60],
            ['Product Photography',    'Photography sessions for products.',             120.00, 60],
        ];
        foreach ($packages as [$name, $desc, $price, $duration]) {
            Package::firstOrCreate(['name' => $name], ['description' => $desc, 'price' => $price, 'duration' => $duration]);
        }

        // Demo slots for the test photographer. Change PHOTOGRAPHER_ID to the id
        // of photographer@photostudio.com in your auth_db (check GET /api/admin/photographers).
        $photographerId = (int) env('SEED_PHOTOGRAPHER_ID', 2);

        foreach (range(1, 5) as $d) {
            $date = now()->addDays($d)->toDateString();
            foreach ([['10:00', '11:30'], ['13:00', '14:30'], ['16:00', '17:30']] as [$s, $e]) {
                Availability::firstOrCreate(
                    ['photographer_id' => $photographerId, 'date' => $date, 'start_time' => $s . ':00'],
                    ['photographer_name' => env('SEED_PHOTOGRAPHER_NAME', 'Test Photographer'), 'end_time' => $e . ':00', 'is_booked' => false]
                );
            }
        }
    }
}
