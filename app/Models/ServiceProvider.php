<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ServiceProvider extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $table = "service_providers";
    protected $guarded = ["id", "created_at", "updated_at"];
}
