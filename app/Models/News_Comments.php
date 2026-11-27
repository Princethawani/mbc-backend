<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class News_Comments extends Model
{
    use HasFactory;

    protected $table = 'news_comments';

    protected $fillable = [
        'userId',
        'newsId',
        'content',
        'parentId',
        'reactionId',
    ];

    public function user()
    {
        return $this->belongsTo(User::class, 'userId');
    }

    public function parentComment()
    {
        return $this->belongsTo(News_Comments::class, 'parentId');
    }

    public function replies()
    {
        return $this->hasMany(News_Comments::class, 'parentId');
    }

    public function reactions()
    {
        return $this->hasMany(NewsReaction::class, 'commentId', 'id');
    }
}
