<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewsCommentsReaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'userId',
        'commentId',
        'reaction',

    ];

        public function comments()
    {
        return $this->hasMany(newsComments::class, 'commentId', 'id');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'userId', 'id');
    }
}
