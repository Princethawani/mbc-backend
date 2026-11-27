<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CategoryApp extends Model
{
    use HasFactory;

    public $timestamps = false;

    protected $table = 'category';

    protected $fillable = ['name', 'thumbnailUrl'];

    public function subcategories()
    {
        return $this->hasMany(SubcategoryApp::class, "categoryId", "id");
    }
    public function programs()
    {
        return $this->hasMany(Program::class);
    }
}
