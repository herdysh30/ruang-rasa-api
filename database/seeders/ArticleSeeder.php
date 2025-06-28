<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Article; // Import model Article
use App\Models\User;    // Import model User
use Illuminate\Support\Str;

class ArticleSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminUser = User::where('email', 'admin@ruangrasa.com')->first();
        $userBiasa = User::where('email', 'user@ruangrasa.com')->first();

        // Artikel oleh Admin (Published)
        Article::create([
            'title' => 'Strategi Efektif Mengelola Waktu',
            'category' => 'Tips Belajar',
            'content' => 'Artikel ini membahas berbagai strategi untuk mengelola waktu agar belajar lebih efektif...',
            'images' => ['article_images/artikel_waktu.jpg'],
            'status' => 'published',
            'author_id' => $adminUser->id,
            'author_name' => 'Tim Pojok Tenang',
            'views_count' => 100,
            'published_at' => now(),
            'related_count' => 15, // Default 0, bisa diset di seeder
            'comment_count' => 7, // Default 0, bisa diset di seeder
        ]);

        // Artikel oleh User Biasa (Draft, menunggu persetujuan)
        Article::create([
            'title' => 'Pengalaman Latihan Coding Setiap Hari',
            'category' => 'Motivasi',
            'content' => 'Melatih coding setiap hari membawa banyak perubahan positif, meskipun kadang melelahkan...',
            'images' => [],
            'status' => 'draft',
            'author_id' => $userBiasa->id,
            'author_name' => null, // Akan diambil dari username user
            'views_count' => 0,
            'published_at' => null, // Belum dipublikasi
            'related_count' => 0,
            'comment_count' => 0,
        ]);

        // Artikel oleh User Biasa (Pending Review)
        Article::create([
            'title' => 'Cara Membuat Jurnal Akademik yang Baik',
            'category' => 'Tips Menulis',
            'content' => 'Panduan singkat tentang struktur dan gaya penulisan jurnal akademik yang efektif...',
            'images' => [],
            'status' => 'pending_review',
            'author_id' => $userBiasa->id,
            'author_name' => null,
            'views_count' => 0,
            'published_at' => null,
            'related_count' => 0,
            'comment_count' => 0,
        ]);

        // Artikel Dummy lainnya dengan Factory
        Article::factory(5)->create([
            'status' => 'published',
            'author_id' => $adminUser->id,
            'published_at' => now(),
        ]);
    }
}
