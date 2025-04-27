<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class RadioStreamPrograms extends Model
{
    use HasFactory;
    protected $table = "radio_stream_programs";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["name","uploader"];
}
