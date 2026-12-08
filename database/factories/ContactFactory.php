<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

class ContactFactory extends Factory
{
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
