<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ProgramView extends Model
{
    use HasFactory;

    protected $fillable = [
        'programId',
        'userId',
    ];

    // Relationship with Stream model
    public function program()
    {
        return $this->belongsTo(Program::class);
    }

    // Relationship with User model
    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
