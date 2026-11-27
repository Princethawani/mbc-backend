<?php

namespace App\Models;
use App\Models\pollOPtions;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Voting extends Model
{
    use HasFactory;
    protected $table = "voting_links";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["title","link","uploader","startDate", "endDate"];
}
