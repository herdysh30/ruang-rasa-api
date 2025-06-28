<?php

namespace Database\Factories;

use App\Models\Article; // Import model Article
use App\Models\User;    // Import model User (untuk author_id)
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Article>
 */
class ArticleFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Article::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Ambil author_id random dari database untuk artikel
        // Pastikan UserSeeder sudah berjalan sebelum ArticleSeeder
        $authorId = User::inRandomOrder()->first()->id ?? User::factory()->create()->id;
        $authorName = User::find($authorId)->username ?? 'Unknown Author';

        return [
            'title' => fake()->sentence(rand(5, 10)), // Judul acak
            'category' => fake()->randomElement(['Manajemen Stres', 'Tips Belajar', 'Motivasi Diri', 'Kesehatan Mental', 'Produktifitas']),
            'content' => fake()->paragraphs(rand(5, 15), true), // Konten beberapa paragraf
            'images' => fake()->boolean(20) ? [
                'article_images/' . Str::random(20) . '.png',
                'article_images/' . Str::random(20) . '.jpg',
            ] : [], // 20% kemungkinan ada gambar dummy
            'status' => fake()->randomElement(['draft', 'published']), // Status acak
            'author_id' => $authorId,
            'author_name' => fake()->boolean(20) ? fake()->name() : $authorName, // 20% kemungkinan nama penulis custom
            'views_count' => fake()->numberBetween(0, 500),
            'published_at' => fake()->boolean(70) ? fake()->dateTimeBetween('-1 year', 'now') : null, // 70% kemungkinan sudah published
            'related_count' => fake()->numberBetween(0, 100), // Default 0
            'comment_count' => fake()->numberBetween(0, 50), // Default 0
        ];
    }

    /**
     * Indicate that the article should be published.
     */
    public function published(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    /**
     * Indicate that the article should be in draft.
     */
    public function draft(): static
    {
        return $this->state(fn(array $attributes) => [
            'status' => 'draft',
            'published_at' => null,
        ]);
    }
}
