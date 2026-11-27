<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

/**
 * A mobile-money payment attempt (Airtel Money / Mpamba).
 * Created by SubscriptionController@pushPaymentAPI and updated by the
 * provider callback. Was referenced everywhere but the model was missing.
 */
class Transaction extends Model
{
    use HasFactory;

    protected $table = "transactions";

    protected $casts = [
        'amount'     => 'float',
        'is_sandbox' => 'boolean',
    ];

    public function payer()
    {
        return $this->belongsTo(User::class, 'payer_user_id');
    }

    public function subscription()
    {
        return $this->hasOne(Subscription::class);
    }
}
