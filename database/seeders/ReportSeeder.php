<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Journal;
use App\Models\Comment;
use App\Models\Report;

class ReportSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $journals = Journal::all();
        $comments = Comment::all();

        if ($journals->isNotEmpty()) {
            Report::create([
                'journal_id' => $journals->random()->id,
                'comment_id' => null,
                'reason' => 'Konten tidak pantas atau mengandung ujaran kebencian.',
            ]);
        }

        if ($comments->isNotEmpty()) {
            $commentToReport = $comments->random();
            Report::create([
                'journal_id' => $commentToReport->commentable_type === Journal::class ? $commentToReport->commentable_id : null,
                'comment_id' => $commentToReport->id,
                'reason' => 'Komentar ini melecehkan orang lain.',
            ]);
        }
    }
}
