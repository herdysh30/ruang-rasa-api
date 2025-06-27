<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OpenApi\Annotations as OA; // Untuk Swagger

/**
 * @OA\Schema(
 * schema="Article",
 * required={"title", "category", "content"},
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="author_id", type="integer", nullable=true, example=1, description="ID of the user who authored the article. Null if anonymous."),
 * @OA\Property(property="author_name", type="string", nullable=true, example="Tim Ruang Rasa", description="Display name of the author if author_id is null, or custom author name."),
 * @OA\Property(property="display_author_name", type="string", readOnly=true, example="Tim Ruang Rasa", description="Computed display author name (from author_id or author_name)."),
 * @OA\Property(property="title", type="string", example="Tips Menjaga Kesehatan Mental"),
 * @OA\Property(property="category", type="string", example="Kesehatan Mental"),
 * @OA\Property(property="content", type="string", example="Ini adalah isi lengkap artikel tentang kesehatan mental..."),
 * @OA\Property(property="images", type="array", @OA\Items(type="string"), nullable=true, example={"article_images/image1.jpg", "article_images/image2.png"}),
 * @OA\Property(property="views_count", type="integer", readOnly=true, example=123),
 * @OA\Property(property="status", type="string", enum={"draft", "published", "pulled"}, example="published", description="Current status of the article."),
 * @OA\Property(property="published_at", type="string", format="date-time", nullable=true, example="2023-10-27T10:00:00.000000Z", description="Timestamp when the article was published."),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-10-27T08:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-10-27T09:30:00.000000Z")
 * )
 */
class Article extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'category',
        'content',
        'images',
        'status',
        'author_id',
        'author_name',
        'views_count',
        'related_count',
        'comment_count',
        'published_at',
    ];

    protected $casts = [
        'images' => 'array',
        'published_at' => 'datetime',
    ];

    // Relasi dengan User jika ada author_id
    public function author()
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    // Accessor untuk menampilkan nama penulis
    public function getDisplayAuthorNameAttribute(): string
    {
        return $this->author->username ?? ($this->author_name ?? 'Unknown');
    }

    public function related()
    {
        return $this->morphMany(Related::class, 'likable');
    }

    public function comments()
    {
        return $this->morphMany(Comment::class, 'commentable');
    }

    protected $appends = ['display_author_name'];
}
