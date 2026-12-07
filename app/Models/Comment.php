<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;

class Comment extends Model
{
    use HasFactory;

    protected $table = 'comments';

    protected $fillable = [
        'userId',
        'programId',
        'content',   
//        'parentId',
//        'reactionId',
    ];  

    public function user()
    {
        return $this->belongsTo(User::class, 'userId');
    }

    public function parentComment()
    {
        return $this->belongsTo(Comment::class, 'parentId');
    }

//    Wongani Msumba
    public function replies()
    {
        return $this->hasMany(Reply::class, 'commentId');
    }
    public function reactions()
    {
        return $this->hasMany(Reaction::class, 'commentId', 'id'); 
    }

    //    public function replies()
//    {
//        return $this->hasMany(Comment::class, 'parentId');
//    }
//
//    public function reactions()
//    {
//        return $this->hasMany(Comment::class, 'parentId')->whereNotNull('reactionId');
//    }

}

