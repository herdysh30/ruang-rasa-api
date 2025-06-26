<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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

    protected $appends = ['display_username', 'display_avatar_url'];

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function related()
    {
        return $this->hasMany(Related::class);
    }

    // Relasi dengan tabel comments
    public function comments()
    {
        return $this->hasMany(Comment::class);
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
}
