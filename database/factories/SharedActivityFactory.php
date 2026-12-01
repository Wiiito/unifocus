<?php

namespace Database\Factories;

use App\Models\SharedActivity;
use App\Models\SubjectCommunity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SharedActivity>
 */
class SharedActivityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject_community_id' => SubjectCommunity::factory(),
        ];
    }
}
