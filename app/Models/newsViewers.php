<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class newsViewers extends Model
{
    use HasFactory;
    protected  $table = "news_viewers";

    public function news() {
        return $this->belongsTo(News::class, 'newsId');
    }
}
