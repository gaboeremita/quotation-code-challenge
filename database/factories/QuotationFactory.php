<?php

namespace Database\Factories;

use App\Enums\Currency;
use App\Models\Quotation;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Quotation>
 */
class QuotationFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'currency_id' => $this->faker->randomElement(Currency::cases())->value,
            'total' => $this->faker->randomFloat(2, 50, 1000),
        ];
    }
}
