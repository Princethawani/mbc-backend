<?php

namespace App\Models;

use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\DB;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Laravel\Jetstream\HasProfilePhoto;
use Laravel\Sanctum\HasApiTokens;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    use HasApiTokens;
    use HasFactory;
    use HasProfilePhoto;
    use Notifiable;
    use TwoFactorAuthenticatable;
    use HasRoles;

    /**
     * The attributes that are mass assignable.
     *
     * @var string[]
     */
    protected $fillable = [
        'id',
        'name',
        'phone',
        'email',
        'dob',
        'gender',
        'country',
        'city',
        'password',
        'role',
        'created_at',
        'updated_at',
    ];
    public $timestamps = false;

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
        "pivot_aa_provider_fee"
    ];

    /**
     * The attributes that should be cast.
     *
     * @var array
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'last_seen_at' => 'datetime',
    ];

    /** A user is "online" if the app sent a heartbeat within this many seconds (2 missed beats). */
    const ONLINE_WINDOW_SECONDS = 120;

    /** Users whose mobile app sent a heartbeat recently. */
    public function scopeOnline($query)
    {
        return $query->where('last_seen_at', '>=', now()->subSeconds(self::ONLINE_WINDOW_SECONDS));
    }

    public function getIsOnlineAttribute(): bool
    {
        return $this->last_seen_at !== null
            && $this->last_seen_at->gte(now()->subSeconds(self::ONLINE_WINDOW_SECONDS));
    }

    /**
     * The accessors to append to the model's array form.
     *
     * @var array
     */
//    protected $appends = [
//        'profile_photo_url',
//    ];

    /**
     * Get the subscriptions for the user.
     */
    public function subscriptions()
    {
        return $this->hasMany(Subscription::class);
    }

    public function reactions()
    {
        return $this->hasMany(Reaction::class, 'userId', 'id');
    }

    public function comments()
    {
        return $this->hasMany(Comment::class, 'userId', 'id');
    }

    
}


//select `aa_provider_fees`.*, `aa_user_subscriptions`.`aa_user_id` as `pivot_aa_user_id`, `aa_user_subscriptions`.`aa_provider_fee` as `pivot_aa_provider_fee`, `aa_user_subscriptions`.`start_date` as `pivot_start_date`, `aa_user_subscriptions`.`end_date` as `pivot_end_date` from `aa_provider_fees` inner join `aa_user_subscriptions` on `aa_provider_fees`.`id` = `aa_user_subscriptions`.`aa_provider_fee` where `aa_user_subscriptions`.`aa_user_id` = 74 and (`status` = paid)
