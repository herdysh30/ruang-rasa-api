<?php

namespace Database\Factories;

use App\Models\Journal; // Import model Journal
use App\Models\User;    // Import model User (untuk user_id)
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/**
 * @extends \Illuminate\Database\Eloquent\Factories\Factory<\App\Models\Journal>
 */
class JournalFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = Journal::class;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        // Ambil user_id random dari database untuk user_id jurnal
        // Pastikan UserSeeder sudah berjalan sebelum JournalSeeder
        $userId = User::inRandomOrder()->first()->id ?? User::factory()->create()->id;

        // Tentukan apakah jurnal ini anonim (misal 20% kemungkinan)
        $isAnonymous = fake()->boolean(20);

        return [
            'category' => fake()->randomElement(['Motivasi', 'Pengalaman Belajar', 'Tips Kuliah', 'Keluh Kesah', 'Inspirasi']),
            'content' => fake()->paragraph(rand(3, 10)), // Konten paragraf acak
            'images' => fake()->boolean(30) ? [
                'images/' . Str::random(20) . '.png',
                'images/' . Str::random(20) . '.jpg',
            ] : [], // 30% kemungkinan ada gambar dummy
            'status' => 'published', // Default status published untuk factory
            'related_count' => fake()->numberBetween(0, 50),
            'comment_count' => fake()->numberBetween(0, 20),
            'repost_count' => fake()->numberBetween(0, 10),
            'share_count' => fake()->numberBetween(0, 30),

            // Logika untuk user_id dan anonymous_username/avatar
            'user_id' => $isAnonymous ? null : $userId,
            'anonymous_username' => $isAnonymous ? 'Anonim ' . fake()->firstName() : null,
            'anonymous_avatar_url' => $isAnonymous ? 'https://api.dicebear.com/8.x/pixel-art/svg?seed=' . Str::random(8) : null,
        ];
    }
}
