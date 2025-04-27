<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class newsComments extends Model
{
    use HasFactory;
    protected  $table = "news_comments";

    public function  news() {
        return $this->belongsTo(News::class, 'newsId');
    }
    public function user() {
        return $this->belongsTo(User::class, 'userId');
    }

    public function reactions()
    {
        return $this->hasMany(NewsCommentsReaction::class, 'commentId', 'id');
    }

//    public function reactions()
//    {
//        return $this->hasMany(NewsReaction::class, 'commentId', 'id');
//    }


}
