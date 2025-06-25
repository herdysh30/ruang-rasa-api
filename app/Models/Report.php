<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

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
