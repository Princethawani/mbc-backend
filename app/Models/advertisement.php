<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class advertisement extends Model
{
    use HasFactory;

    protected $table = "advertisements";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["userId","title", "description", "videoUrl", "startDate", "endDate"];

}
