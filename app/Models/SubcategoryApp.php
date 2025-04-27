<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SubcategoryApp extends Model
{
    use HasFactory;

    protected $table = 'sub_category';

    protected $fillable = ['categoryId', 'name', 'thumbnailUrl'];

    public function category()
    {
        return $this->belongsTo(CategoryApp::class, 'categoryId');
    }

    public function programs()
    {
        return $this->hasMany(ProgramApp::class, 'subCategoryId');
    }
}
