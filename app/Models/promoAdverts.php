<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class promoAdverts extends Model
{
    use HasFactory;
    protected $table = "promo_adverts";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["userId","title", "videoUrl", "startDate", "endDate"];
}
