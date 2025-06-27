<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use OpenApi\Annotations as OA;

/**
 * @OA\Schema(
 * schema="Related",
 * title="Related",
 * description="Model representing a user's like/relation to a likable resource (Journal or Article).",
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="likable_id", type="integer", example=1, description="ID of the resource that was liked (journal or article)."),
 * @OA\Property(property="likable_type", type="string", example="App\\Models\\Journal", description="Type of the likable resource (e.g., 'App\\Models\\Journal', 'App\\Models\\Article')."),
 * @OA\Property(property="user_id", type="integer", example=101, description="ID of the user who liked the resource."),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * )
 */
class Related extends Model
{
    use HasFactory;

    protected $table = 'related'; 

    protected $fillable = [
        'likable_id',   
        'likable_type', 
        'user_id',
    ];

    public function likable()
    {
        return $this->morphTo();
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
