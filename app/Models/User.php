<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    /** @use HasFactory<\Database\Factories\UserFactory> */
    use HasFactory, Notifiable, HasApiTokens;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'username',
        'email',
        'role',
        'password',
        'avatar_url',
        'verification_token',
        'verification_token_expires_at',
        'email_verified_at',
    ];

    // Relasi dengan Journal (1 user bisa menulis banyak jurnal)
    public function journals()
    {
        return $this->hasMany(Journal::class);
    }

    // Relasi dengan Related (1 user bisa like banyak jurnal)
    public function related()
    {
        return $this->hasMany(Related::class);
    }

    // Relasi dengan Comment (1 user bisa memberi banyak komentar)
    public function comments()
    {
        return $this->hasMany(Comment::class);
    }

    // Relasi dengan Repost (1 user bisa repost banyak jurnal)
    public function reposts()
    {
        return $this->hasMany(Repost::class);
    }

    // Relasi dengan Share (1 user bisa share banyak jurnal)
    public function shares()
    {
        return $this->hasMany(Share::class);
    }

    /**
     * Menentukan apakah user adalah admin
     */
    public function isAdmin()
    {
        return $this->role === 'admin';
    }

    /**
     * Menentukan apakah user adalah user biasa
     */
    public function isUser()
    {
        return $this->role === 'user';
    }

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }
}
