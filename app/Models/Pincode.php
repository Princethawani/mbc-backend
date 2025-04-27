<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Pincode extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $table = "user_pincodes";
    protected $guarded = ["id", "created_at", "updated_at"];
}
