<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Season extends Model
{
    use HasFactory;

    protected  $table = "seasons";
    protected $guarded = ["id", "created_at", "updated_at", "subcategoryId"];

    protected  $fillable = ["name", "uploader", "season_number"];

    public  function  subcategory() {
        return $this->belongsTo(SubCategory::class, 'subcategoryId');
    }
}
