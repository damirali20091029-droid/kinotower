<?php

namespace Database\Factories;

use App\Models\Country;
use App\Models\Film;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Film>
 */
class FilmFactory extends Factory
{
    public function definition(): array
    {
        return [
            'name' => fake()->unique()->words(3, true),
            'description' => fake()->paragraph(),
            'country_id' => Country::factory(),
            'duration' => fake()->numberBetween(60, 180),
            'year_of_issue' => fake()->numberBetween(1990, 2025),
            'age' => fake()->randomElement([0, 6, 12, 16, 18]),
            'link_img' => null,
            'link_kinopoisk' => null,
            'link_video' => fake()->url(),
        ];
    }
}