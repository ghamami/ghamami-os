<?php

namespace Database\Factories;

use App\Models\Customer;
use Illuminate\Database\Eloquent\Factories\Factory;

/** @extends Factory<Customer> */
class CustomerFactory extends Factory
{
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'phone' => '09'.fake()->unique()->numerify('#########'),
            'source' => Customer::SOURCE_MANUAL,
        ];
    }

    public function fromCrm(int $externalId): static
    {
        return $this->state(fn () => [
            'external_id' => $externalId,
            'source' => Customer::SOURCE_CRM,
        ]);
    }
}
