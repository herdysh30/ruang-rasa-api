<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Journal; // Import model Journal
use App\Models\User;    // Import model User
use Illuminate\Support\Str; // Untuk string random

class JournalSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Pastikan ada user untuk relasi
        $adminUser = User::where('email', 'admin@ruangrasa.com')->first();
        $userBiasa = User::where('email', 'user@ruangrasa.com')->first();
        $userKedua = User::where('email', 'user2@ruangrasa.com')->first();
        $randomUser = User::factory()->create(); // Tambahan user random jika belum ada cukup

        // Jurnal oleh Admin
        Journal::create([
            'category' => 'Motivasi',
            'content' => 'Jurnal inspiratif dari admin: Jangan menyerah, proses adalah bagian dari perjalanan!',
            'images' => ['images/journal_admin_1.png', 'images/journal_admin_2.jpg'],
            'status' => 'published',
            'user_id' => $adminUser->id,
            'anonymous_username' => null,
            'anonymous_avatar_url' => null,
            'related_count' => 5,
            'comment_count' => 3,
            'repost_count' => 2,
            'share_count' => 10,
        ]);

        // Jurnal oleh User Biasa (buat 3 untuk memenuhi syarat artikel)
        for ($i = 1; $i <= 3; $i++) {
            Journal::create([
                'category' => 'Pengalaman Belajar',
                'content' => "Jurnal ke-$i dari user biasa: Belajar Laravel memang menantang, tapi seru!",
                'images' => [],
                'status' => 'published',
                'user_id' => $userBiasa->id,
                'anonymous_username' => null,
                'anonymous_avatar_url' => null,
                'related_count' => $i * 2,
                'comment_count' => $i,
                'repost_count' => 0,
                'share_count' => 0,
            ]);
        }

        // Jurnal Anonim
        Journal::create([
            'category' => 'Keluh Kesah',
            'content' => 'Tugas kuliah banyak banget, rasanya mau nangis. Tapi harus semangat!',
            'images' => [],
            'status' => 'published',
            'user_id' => null,
            'anonymous_username' => 'Pengelana Senja',
            'anonymous_avatar_url' => 'https://api.dicebear.com/8.x/pixel-art/svg?seed=Pengelana',
            'related_count' => 1,
            'comment_count' => 0,
            'repost_count' => 0,
            'share_count' => 0,
        ]);

        // Jurnal Dummy lainnya dengan Factory
        Journal::factory(5)->create([
            'user_id' => $userKedua->id, // Jurnal dari user kedua
        ]);
        Journal::factory(5)->create(); // Jurnal dari user random
    }
}
