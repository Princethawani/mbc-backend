<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class pollOPtions extends Model
{
    use HasFactory;

    protected $table = "poll_options";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["pollId","uploader","option", "votes"];
}
