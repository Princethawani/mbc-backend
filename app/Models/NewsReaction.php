<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class NewsReaction extends Model
{
    use HasFactory;

    protected $fillable = [
        'userId',
        'newsId',
        'reaction',

    ];

//    public function comment()
//    {
//        return $this->belongsTo(newsComments::class, 'commentId', 'id');
//    }
//    public function comments()
//    {
//        return $this->hasMany(newsComments::class, 'commentId', 'id');
//    }

    public function news()
    {
        return $this->hasMany(News::class, 'newsId', 'id');
    }


    public function user()
    {
        return $this->belongsTo(User::class, 'userId', 'id');
    }
}
