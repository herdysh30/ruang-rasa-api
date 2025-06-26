<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 * schema="Related",
 * title="Related",
 * description="Model representing a user's like/relation to a journal.",
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="journal_id", type="integer", example=1, description="ID of the journal that was liked."),
 * @OA\Property(property="user_id", type="integer", example=101, description="ID of the user who liked the journal."),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * )
 */
class Related extends Model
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
