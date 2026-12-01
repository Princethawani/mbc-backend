<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * On-demand (VOD) TV program. Table: programs.
 * (There used to be two files declaring this class, program.php and Program.php; this is the single one.)
 */
class Program extends Model
{
    use HasFactory;

    protected $fillable = [
        'title',
        'filename',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'categoryId');
    }

    public function viewers()
    {
        return $this->hasMany(vodViewers::class, 'programId');
    }
}
