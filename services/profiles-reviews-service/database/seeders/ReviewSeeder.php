<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use App\Models\Review;

class ReviewSeeder extends Seeder
{
    public function run(): void
    {
        $reviews = [
            [
                'booking_id' => 900001,
                'client_user_id' => 1,
                'photographer_id' => 2,
                'rating' => 5,
                'comment' => 'Amazing photography session!',
            ],
            [
                'booking_id' => 900002,
                'client_user_id' => 3,
                'photographer_id' => 2,
                'rating' => 4,
                'comment' => 'Great experience and beautiful photos.',
            ],
            [
                'booking_id' => 900003,
                'client_user_id' => 4,
                'photographer_id' => 5,
                'rating' => 5,
                'comment' => 'Very professional photographer!',
            ],
        ];

        foreach ($reviews as $review) {
            Review::updateOrCreate(
                ['booking_id' => $review['booking_id']],
                $review
            );
        }
    }
}
