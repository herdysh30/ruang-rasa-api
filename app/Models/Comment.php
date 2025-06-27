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
 * @OA\Property(property="commentable_id", type="integer", example=1, description="ID of the resource this comment belongs to (journal or article)."),
 * @OA\Property(property="commentable_type", type="string", example="App\\Models\\Journal", description="Type of the commentable resource (e.g., 'App\\Models\\Journal', 'App\\Models\\Article')."), 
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
 * description="Direct replies to this comment (eager loaded).",
 * example={ { "id": 11, "comment": "Balasan pertama.", "user_id": 2, "commentable_id": 1, "commentable_type": "App\\Models\\Journal", "parent_id": 1, "created_at": "2023-01-01T12:05:00.000000Z", "updated_at": "2023-01-01T12:05:00.000000Z", "user": { "id": 2, "username": "jane_doe" }, "replies": {} } }
 * ),
 * )
 */
class Comment extends Model
{
    use HasFactory;

    protected $fillable = [
        'commentable_id',
        'commentable_type',
        'comment',
        'images',
        'parent_id',
        'user_id',
    ];

    protected $casts = [
        'images' => 'array', 
    ];

    public function commentable()
    {
        return $this->morphTo();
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
