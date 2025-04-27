<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class News extends Model
{
    use HasFactory;
    protected $table = "news";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["uploader","title", "content", "author","attachmentUrl","attachmentUrl2","attachmentUrl3"];

    public function readers() {
        return $this->hasMany(newsViewers::class);
    }
    public  function comments() {
        return $this->hasMany(newsComments::class, 'newsId')->orderBy('created_at','desc');
    }

    public function reactions()
    {
        return $this->hasMany(NewsReaction::class, 'newsId');
        
    }


}
