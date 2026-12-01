<?php

namespace Database\Factories;

use App\Models\CommunityComment;
use App\Models\SubjectCommunity;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<CommunityComment>
 */
class CommunityCommentFactory extends Factory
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
            'shared_activity_id' => null,
            'user_id' => User::factory(),
            'body' => fake()->sentence(),
        ];
    }
}
