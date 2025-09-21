<?php

namespace Database\Factories;

use App\Models\Review;
use App\Models\User;
use App\Models\Proposal;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Review>
 */
class ReviewFactory extends Factory
{
    protected $model = Review::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $reviewerUser = User::whereHas('role', function ($query) {
            $query->where('name', 'Reviewer');
        })->inRandomOrder()->first();

        $proposal = Proposal::inRandomOrder()->first();

        return [
            'reviewer_id' => $reviewerUser ? $reviewerUser->id : User::factory()->create()->id,
            'proposal_id' => $proposal ? $proposal->id : Proposal::factory()->create()->id,
            'rating' => $this->faker->numberBetween(1, 10),
            'comment' => $this->faker->paragraph(1),
        ];
    }
}
