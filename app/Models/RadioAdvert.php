<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadioAdvert extends Model
{
    use HasFactory;

    protected $table = 'radio_adverts';

    protected $fillable = ['title', 'videoUrl'];
}
