<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Stream extends Model
{
    use HasFactory;
    protected $fillable =
        [
            'name',
            'url',
            'views_count'
        ];

    public function views()
    {
        return $this->hasMany(StreamView::class);
    }
}
