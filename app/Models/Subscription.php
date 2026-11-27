<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A paid subscription period, created by the payment callback
 * (SubscriptionController@paymentCallbackAPI).
 *
 * File/class renamed from "subscription": on Linux the autoloader is
 * case-sensitive, so App\Models\Subscription never loaded before.
 */
class Subscription extends Model
{
    use HasFactory;

    protected $table = "subscriptions";

    protected $casts = [
        'start_date' => 'datetime',
        'end_date'   => 'datetime',
        'is_sandbox' => 'boolean',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function transaction()
    {
        return $this->belongsTo(Transaction::class);
    }
}
