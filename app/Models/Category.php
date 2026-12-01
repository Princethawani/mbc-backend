<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;
    protected $table = "category";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["name","thumbnailUrl","uploader"];

    public  function  programs() {
        return $this->hasMany(Program::class, 'categoryId');
    }
    public function subcategories()
    {
        return $this->hasMany(SubCategory::class, 'categoryId');
    }

    public function seasons()
    {
        return $this->hasMany(Season::class);
    }

//    public function programs()
//    {
//        return $this->hasMany(Program::class);
//    }
}
