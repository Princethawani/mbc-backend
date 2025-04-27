<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use App\Models\User;
  
class TV_Comments extends Model
{
    use HasFactory;

    protected $table = 'comments';

    protected $fillable = [
        'userId',  
        'programId',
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
        return $this->belongsTo(TV_Comments::class, 'parentId');
    }

    public function replies()
    {
        return $this->hasMany(TV_Comments::class, 'parentId');
    }

    public function reactions()
    {
        return $this->hasMany(TV_Comments::class, 'parentId')->whereNotNull('reactionId');
    }
}

