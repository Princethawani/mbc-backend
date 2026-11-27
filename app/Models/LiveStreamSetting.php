<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class LiveStreamSetting  extends Model
{
    use HasFactory;
    public $timestamps = false;
    protected $table = "live_stream_settings";
    protected $fillable = ["channel", "hls_base_url"];

    protected $guarded = ["id", "created_at", "updated_at"];
}
