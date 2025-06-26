<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * @OA\Schema(
 * schema="Report",
 * title="Report",
 * description="Report model",
 * @OA\Property(property="id", type="integer", readOnly=true, example=1),
 * @OA\Property(property="journal_id", type="integer", nullable=true, example=1, description="ID of the reported journal."),
 * @OA\Property(property="comment_id", type="integer", nullable=true, example=1, description="ID of the reported comment."),
 * @OA\Property(property="reason", type="string", example="Konten ini mengandung ujaran kebencian."),
 * @OA\Property(property="created_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * @OA\Property(property="updated_at", type="string", format="date-time", readOnly=true, example="2023-01-01T12:00:00.000000Z"),
 * )
 */
class Report extends Model
{
    use HasFactory;

    protected $fillable = [
        'journal_id',
        'comment_id',
        'reason',
    ];
  
    public function journal()
    {
        return $this->belongsTo(Journal::class);
    }
  
    public function comment()
    {
        return $this->belongsTo(Comment::class);
    }
}
