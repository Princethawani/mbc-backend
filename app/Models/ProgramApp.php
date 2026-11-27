<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramApp extends Model
{
    use HasFactory;

    protected $table = 'programs';

    protected $fillable = ['categoryId', 'subcategoryId', 'title', 'description', 'thumbnailUrl', 'videoUrl'];

    public function category()
    {
        return $this->belongsTo(CategoryApp::class, 'categoryId');
    }

    public function subcategory()
    {
        return $this->belongsTo(SubcategoryApp::class, 'subcategoryId');
    }

}
