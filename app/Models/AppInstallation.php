<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AppInstallation extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $table = "app_installations";
    protected $guarded = ["id", "created_at", "updated_at"];
}
