<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 * schema="Comment",
 * title="Comment",
 * description="Comment model",
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="journal_id", type="integer", example=1, description="ID of the journal this comment belongs to."),
 * @OA\Property(property="comment", type="string", example="Jurnal ini sangat relevan dengan perasaanku."),
 * @OA\Property(property="images", type="array", @OA\Items(type="string"), nullable=true, example={"comments_images/abc.png"}),
 * @OA\Property(property="parent_id", type="integer", nullable=true, example=10, description="ID of the parent comment if this is a reply."),
 * @OA\Property(property="user_id", type="integer", example=1, description="ID of the user who posted this comment."),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="user", ref="#/components/schemas/User", description="The user who posted this comment (eager loaded)."),
 * @OA\Property(
 * property="replies",
 * type="array",
 * @OA\Items(ref="#/components/schemas/Comment"),
 * description="Direct replies to this comment (eager loaded)."
 * ),
 * )
 */
class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'journal_id',
        'comment',
        'images',
        'parent_id',
        'user_id',
    ];

    protected $casts = [
        'images' => 'array', 
    ];

    public function journal()
    {
        return $this->belongsTo(Journal::class);
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function parent()
    {
        return $this->belongsTo(Comment::class, 'parent_id');
    }

    public function replies()
    {
        return $this->hasMany(Comment::class, 'parent_id');
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }
}
