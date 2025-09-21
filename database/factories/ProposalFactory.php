<?php

namespace Database\Factories;

use App\Models\Proposal;
use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Proposal>
 */
class ProposalFactory extends Factory
{
    protected $model = Proposal::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        $speakerUser = User::whereHas('role', function ($query) {
            $query->where('name', 'Speaker');
        })->inRandomOrder()->first();

        return [
            'user_id' => $speakerUser ? $speakerUser->id : User::factory()->create()->id,
            'title' => $this->faker->sentence(5),
            'description' => $this->faker->paragraph(3),
            'file_path' => null,
            'status' => $this->faker->randomElement(['pending', 'approved', 'rejected']),
        ];
    }
}
