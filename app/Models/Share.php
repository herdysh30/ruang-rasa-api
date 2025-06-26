<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 * schema="Share",
 * title="Share",
 * description="Model representing a user's share activity for a journal.",
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="journal_id", type="integer", example=1, description="ID of the journal that was shared."),
 * @OA\Property(property="user_id", type="integer", example=101, description="ID of the user who shared the journal."),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * )
 */
class Share extends Model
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
