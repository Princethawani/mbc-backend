<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A device running the mobile app (POST /api/register-app-installation).
 * created_at / updated_at are maintained by MySQL column defaults.
 */
class AppInstallation extends Model
{
    use HasFactory;

    /** Devices seen within this many days count as "active". */
    public const ACTIVE_WINDOW_DAYS = 30;

    public $timestamps = false;
    protected $table = "app_installations";
    protected $guarded = ["id", "created_at", "updated_at"];

    protected $casts = [
        'last_seen_at' => 'datetime',
        'open_count'   => 'integer',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}
