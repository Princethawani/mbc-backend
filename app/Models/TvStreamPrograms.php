<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Carbon\Carbon;

class TvStreamPrograms extends Model
{
    use HasFactory;
    protected $table = "tv_stream_programs";
    protected $guarded = ["id", "created_at", "updated_at"];
    protected $fillable = ["name"];


    public function getFormattedCreatedAtAttribute()
    {
        return $this->created_at ? Carbon::parse($this->created_at)->format('Y-m-d H:i:s') : null;
    } // end getFormattedCreatedAtAttribute

    public function getFormattedUpdatedAtAttribute()
    {
        return $this->updated_at ? Carbon::parse($this->updated_at)->format('Y-m-d H:i:s') : null;
    } // end getFormattedUpdatedAtAttribute
} // end class

