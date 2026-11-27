<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class PromoAdvert extends Model
{
    use HasFactory;

    protected $table = 'promo_adverts';

    protected $fillable = ['title', 'videoUrl'];
}
