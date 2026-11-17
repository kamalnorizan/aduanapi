<?php

namespace Database\Factories;

use App\Models\Complaint;
use App\Models\ComplaintImage;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<ComplaintImage>
 */
class ComplaintImageFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'complaint_id' => Complaint::factory(),
            'image_path' => 'complaints/'.fake()->uuid().'.jpg',
        ];
    }
}
