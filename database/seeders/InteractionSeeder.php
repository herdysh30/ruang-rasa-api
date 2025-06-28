<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Journal;
use App\Models\Article;
use App\Models\User;
use App\Models\Related; // Untuk like
use App\Models\Comment; // Untuk komentar
use App\Models\Repost;  // Untuk repost

class InteractionSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $adminUser = User::where('email', 'admin@ruangrasa.com')->first();
        $userBiasa = User::where('email', 'user@ruangrasa.com')->first();
        $userKedua = User::where('email', 'user2@ruangrasa.com')->first();
        $randomUsers = User::inRandomOrder()->limit(5)->get(); // Ambil 5 user random

        $journals = Journal::all();
        $articles = Article::all();

        // 1. Likes (Related)
        if ($journals->isNotEmpty() && $randomUsers->isNotEmpty()) {
            foreach ($journals as $journal) {
                foreach ($randomUsers as $user) {
                    // Randomly like
                    if (rand(0, 1)) { // 50% chance to like
                        Related::create([
                            'likable_id' => $journal->id,
                            'likable_type' => Journal::class,
                            'user_id' => $user->id,
                        ]);
                        $journal->increment('related_count');
                        $journal->save();
                    }
                }
            }
        }
        if ($articles->isNotEmpty() && $randomUsers->isNotEmpty()) {
            foreach ($articles as $article) {
                foreach ($randomUsers as $user) {
                    if (rand(0, 1)) {
                        Related::create([
                            'likable_id' => $article->id,
                            'likable_type' => Article::class,
                            'user_id' => $user->id,
                        ]);
                        $article->increment('related_count');
                        $article->save();
                    }
                }
            }
        }


        // 2. Reposts
        if ($journals->isNotEmpty() && $randomUsers->isNotEmpty()) {
            foreach ($journals as $journal) {
                // User random merepost jurnal random
                $userToRepost = $randomUsers->random();
                if ($userToRepost->id !== $journal->user_id && rand(0, 1)) { // Tidak merepost jurnal sendiri
                    Repost::create([
                        'journal_id' => $journal->id,
                        'user_id' => $userToRepost->id,
                    ]);
                    $journal->increment('repost_count');
                    $journal->save();
                }
            }
        }

        // 3. Comments (Polymorphic)
        if ($journals->isNotEmpty()) {
            foreach ($journals as $journal) {
                // Komentar utama
                $comment1 = Comment::create([
                    'commentable_id' => $journal->id,
                    'commentable_type' => Journal::class,
                    'user_id' => $userBiasa->id,
                    'comment' => 'Komentar pertama di jurnal ' . $journal->id . '.',
                ]);
                $journal->increment('comment_count');
                $journal->save();

                // Balasan ke komentar utama
                if ($comment1) {
                    Comment::create([
                        'commentable_id' => $journal->id,
                        'commentable_type' => Journal::class,
                        'user_id' => $adminUser->id,
                        'comment' => 'Balasan dari admin untuk komentar di jurnal ' . $journal->id . '.',
                        'parent_id' => $comment1->id,
                    ]);
                    $journal->increment('comment_count');
                    $journal->save();
                }
            }
        }

        if ($articles->isNotEmpty()) {
            foreach ($articles as $article) {
                // Komentar utama di artikel
                $commentArticle = Comment::create([
                    'commentable_id' => $article->id,
                    'commentable_type' => Article::class,
                    'user_id' => $userKedua->id,
                    'comment' => 'Artikel ini sangat bagus! Komentar dari user kedua di artikel ' . $article->id . '.',
                ]);
                $article->increment('comment_count');
                $article->save();
            }
        }
    }
}
