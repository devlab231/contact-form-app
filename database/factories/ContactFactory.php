<?php

namespace Database\Factories;

use App\Models\Contact;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends Factory<Contact>
 */
class ContactFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'first_name' => fake()->firstName(),
            'last_name' => fake()->lastName(),
            'gender' => fake()->randomElement([1, 2, 3]),
            'email' => fake()->safeEmail(),
            'tel' => Str::remove('-', fake()->phoneNumber()),
            'address' => fake()->prefecture().fake()->city().fake()->streetAddress(),
            'building' => fake()->optional()->secondaryAddress(),
            'detail' => fake()->realText(),
        ];
    }
}
