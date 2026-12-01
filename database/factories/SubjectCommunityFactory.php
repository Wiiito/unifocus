<?php

namespace Database\Factories;

use App\Models\Institution;
use App\Models\Subject;
use App\Models\SubjectCommunity;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<SubjectCommunity>
 */
class SubjectCommunityFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'subject_id' => Subject::factory(),
            'institution_id' => Institution::factory(),
        ];
    }
}
