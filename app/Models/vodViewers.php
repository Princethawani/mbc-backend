<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class vodViewers extends Model
{
    use HasFactory;
    protected  $table = "vod_viewers";

    public  function  program() {
        return $this->belongsTo(Program::class, 'programId');
    }
}
