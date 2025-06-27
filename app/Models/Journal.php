<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 * schema="Journal",
 * title="Journal",
 * description="Journal model",
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="category", type="string", example="Stres Ujian"),
 * @OA\Property(property="content", type="string", example="Hari ini rasanya mau menyerah saja."),
 * @OA\Property(
 * property="images",
 * type="array",
 * @OA\Items(type="string"),
 * example={"images/Hkl1WtDlRxx4W8DrXzzfVlegZ5DbKhNKVaOJi1ZG.png", "images/ACUQOhvAO85WIgpwDmoGPxeyChI2ztQt0JFkvzLC.png"}
 * ),
 * @OA\Property(property="status", type="string", example="published", enum={"published", "pulled"}),
 * @OA\Property(property="related_count", type="integer", example=10),
 * @OA\Property(property="comment_count", type="integer", example=5),
 * @OA\Property(property="repost_count", type="integer", example=2),
 * @OA\Property(property="share_count", type="integer", example=1),
 * @OA\Property(property="user_id", type="integer", nullable=true, example=1, description="ID of the user who posted this journal (null if anonymous)."),
 * @OA\Property(property="anonymous_username", type="string", nullable=true, example="Anonim Penulis", description="Username used if the journal was posted anonymously."),
 * @OA\Property(property="anonymous_avatar_url", type="string", nullable=true, example="https://api.dicebear.com/8.x/pixel-art/svg?seed=Anon", description="Avatar URL used if the journal was posted anonymously."),
 * @OA\Property(property="display_username", type="string", readOnly=true, example="Anonim Penulis", description="Computed display username (either from user_id or anonymous)."),
 * @OA\Property(property="display_avatar_url", type="string", readOnly=true, example="https://api.dicebear.com/8.x/pixel-art/svg?seed=Anon", description="Computed display avatar URL (either from user_id or anonymous)."),
 * @OA\Property(property="is_liked_by_current_user", type="boolean", readOnly=true, example=true, description="Indicates if the journal is liked by the currently authenticated user."),
 * @OA\Property(
 * property="comments",
 * type="array",
 * @OA\Items(ref="#/components/schemas/Comment"), 
 * description="List of top-level comments for this journal, with nested replies (eager loaded)."
 * ),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * )
 */
class Journal extends Model
{
    use HasFactory;

    protected $table = 'journals';

    protected $fillable = [
        'category',
        'content',
        'images',
        'status',
        'related_count',
        'comment_count',
        'repost_count',
        'share_count',
        'user_id', 
    ];

    protected $casts = [
        'images' => 'array', 
    ];

    protected $appends = ['display_username', 'display_avatar_url', 'is_liked_by_current_user', 'is_reposted_by_current_user'];

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function related()
    {
        return $this->morphMany(Related::class, 'likable');
    }

    // Relasi dengan tabel comments
    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    // Relasi dengan tabel reposts
    public function reposts()
    {
        return $this->hasMany(Repost::class);
    }

    // Relasi dengan tabel shares
    public function shares()
    {
        return $this->hasMany(Share::class);
    }

    // Relasi dengan tabel users
    public function user()
    {
        return $this->belongsTo(User::class);
    }

    // Accessor untuk mendapatkan username yang akan ditampilkan
    public function getDisplayUsernameAttribute(): string
    {
        return $this->user_id ? ($this->user->username ?? '') : ($this->anonymous_username ?? '');
    }

    public function getDisplayAvatarUrlAttribute(): string
    {

        $defaultAvatar = 'https://api.dicebear.com/8.x/initials/svg?seed=AnonUser';
        return $this->user_id
            ? ($this->user->avatar_url ?? $defaultAvatar)
            : ($this->anonymous_avatar_url ?? $defaultAvatar);
    }

    public function getIsLikedByCurrentUserAttribute(): bool
    {
        if (Auth::check()) {
            return $this->related->contains('user_id', Auth::id());
        }
        return false;
    }

    public function getIsRepostedByCurrentUserAttribute(): bool
    {
        if (Auth::check()) {            
            return $this->reposts->contains('user_id', Auth::id());
        }
        return false;
    }
}
