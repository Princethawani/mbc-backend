<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubCategory extends Model
{
    use HasFactory;
    protected $table = "sub_category";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["name","thumbnailUrl","categoryId","uploader","description"];

    public  function seasons() {
        return $this->hasMany(Season::class, 'subcategoryId');
    }
}
