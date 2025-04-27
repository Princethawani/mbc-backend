<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class radioAdverts extends Model
{
    use HasFactory;
    protected $table = "radio_adverts";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["userId","title", "videoUrl", "startDate", "endDate"];
}
