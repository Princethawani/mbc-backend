<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramApp extends Model
{
    use HasFactory;

    protected $table = 'programs';

    /** The app only sees approved programs (or approved ones with changes under review). */
    protected static function booted()
    {
        static::addGlobalScope('approved', function ($query) {
            $query->whereIn($query->getModel()->getTable() . '.approval_status', \App\Services\Approvals::VISIBLE_IN_APP);
        });
    }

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
