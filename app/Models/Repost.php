<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 * schema="Repost",
 * title="Repost",
 * description="Model representing a user's repost of a journal.",
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="journal_id", type="integer", example=1, description="ID of the journal that was reposted."),
 * @OA\Property(property="user_id", type="integer", example=101, description="ID of the user who reposted the journal."),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="user", ref="#/components/schemas/User", description="The user who reposted this journal (eager loaded)."),
 * @OA\Property(property="journal", ref="#/components/schemas/Journal", description="The original journal that was reposted (eager loaded)."),
 * )
 */
class Repost extends Model
{
    use HasFactory;

    protected $fillable = [
        'journal_id',
        'user_id',
    ];

    public function journal()
    {
        return $this->belongsTo(Journal::class);
    }


    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
