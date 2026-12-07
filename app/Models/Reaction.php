<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Reaction extends Model
{
    use HasFactory;

    /** Allowed values of reactions.reaction (a database enum). */
    const TYPES = ['like', 'love', 'laugh', 'angry', 'wow'];

    protected $fillable = [
        'userId',
        'commentId',
        'reaction',

    ];

    public function comment()
    {
        return $this->belongsTo(Comment::class, 'commentId', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userId', 'id'); 
    }
}
