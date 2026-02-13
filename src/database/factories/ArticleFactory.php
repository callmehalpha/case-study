<?php

namespace Database\Factories;

use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Article>
 */
class ArticleFactory extends Factory
{
    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'source' => $this->faker->randomElement(['newsapi', 'guardian', 'bbc']),
            'external_id' => $this->faker->uuid(),
            'url' => $this->faker->unique()->url(),
            'title' => $this->faker->sentence(),
            'description' => $this->faker->paragraph(),
            'content' => $this->faker->text(),
            'image_url' => $this->faker->imageUrl(),
            'author' => $this->faker->name(),
            'category' => $this->faker->word(),
            'published_at' => $this->faker->dateTimeBetween('-1 year', 'now'),
            'fetched_at' => now(),
        ];
    }
}
