<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 * schema="User",
 * title="User",
 * description="User model",
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="username", type="string", example="johndoe"),
 * @OA\Property(property="username_change_count", type="integer", readOnly=true, example=0, description="Number of times user has changed username."), 
 * @OA\Property(property="email", type="string", format="email", example="john.doe@example.com"),
 * @OA\Property(property="avatar_url", type="string", nullable=true, example="https://api.dicebear.com/8.x/pixel-art/svg?seed=johndoe"),
 * @OA\Property(property="role", type="string", example="user", enum={"user", "admin"}),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * )
 */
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
        'username_change_count',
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
    public function isAdmin() : bool
    {
        return $this->role === 'admin';
    }

    /**
     * Menentukan apakah user adalah user biasa
     */
    public function isUser() : bool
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
