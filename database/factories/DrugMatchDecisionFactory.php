<?php

namespace Database\Factories;

use App\Enums\DrugMatchDecisionType;
use App\Models\DrugMatchDecision;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<DrugMatchDecision>
 */
class DrugMatchDecisionFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'type' => DrugMatchDecisionType::Merge,
            'position_a' => 'энап hl|tablets|10мг 12.5мг|20',
            'position_b' => 'энап нл|tablets|10мг 12.5мг|20',
            'user_id' => null,
        ];
    }

    /**
     * Indicate that the admin found the two positions to be different drugs.
     */
    public function rejected(): static
    {
        return $this->state(fn (array $attributes) => ['type' => DrugMatchDecisionType::Reject]);
    }
}
