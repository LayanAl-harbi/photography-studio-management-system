<?php

namespace Database\Seeders;

use App\Models\Availability;
use App\Models\PhotographyPackage;
use Illuminate\Database\Seeder;

class BookingSeeder extends Seeder
{
    public function run(): void
    {
        $packages = [
            ['Portrait Photography', 'Individual photography sessions.', 150.00, 120],
            ['Family Photography', 'Photography sessions for families.', 200.00, 120],
            ['Graduation Photography', 'Graduation photography sessions for students.', 180.00, 120],
            ['Product Photography', 'Photography sessions for products.', 120.00, 120],
        ];

        $photographerId = (int) env('SEED_PHOTOGRAPHER_ID', 2);

        $photographerName = env(
            'SEED_PHOTOGRAPHER_NAME',
            'Test Photographer'
        );

        foreach ($packages as $index => [$name, $desc, $price, $duration]) {

            $package = PhotographyPackage::firstOrCreate(
                [
                    'name' => $name,
                    'photographer_id' => $photographerId,
                ],
                [
                    'description' => $desc,
                    'price' => $price,
                    'duration' => $duration,
                    'is_active' => true,
                ]
            );

            foreach (range(1, 7) as $day) {

                $date = now()->addDays($day)->toDateString();

                $startHour = 8 + ($index * 3);

                $startsAt = sprintf(
                    '%s %02d:00:00',
                    $date,
                    $startHour
                );

                $endsAt = sprintf(
                    '%s %02d:00:00',
                    $date,
                    $startHour + 2
                );

                $overlap = Availability::where(
                    'photographer_id',
                    $photographerId
                )
                    ->where('starts_at', '<', $endsAt)
                    ->where('ends_at', '>', $startsAt)
                    ->exists();

                if (!$overlap) {
                    Availability::firstOrCreate(
                        [
                            'photographer_id' => $photographerId,
                            'starts_at' => $startsAt,
                        ],
                        [
                            'package_id' => $package->id,
                            'photographer_name' => $photographerName,
                            'duration_hours' => 2,
                            'ends_at' => $endsAt,
                            'is_available' => true,
                        ]
                    );
                }
            }
        }
    }
}
