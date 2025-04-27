<?php 
// app/Models/DeletedComment.php
namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class DeletedComment extends Model
{
    use HasFactory;

    protected $table = 'deleted_comments';
    protected $primaryKey = 'id';
    public $timestamps = true;  // Ensures Laravel manages created_at and updated_at

    protected $fillable = [
        'comment_id',
        'user_id',
        'content',
        'deleted_at'
    ];
}

