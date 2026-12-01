<?php


namespace App\Helpers;

use App\Models\User;
use Carbon\Carbon;

class SubscriptionHelper
{
    /**
     * Check if the user has an active subscription.
     *
     * @param  User $user
     * @return bool
     */
    public static function UserHasActiveSubscription(User $user)
    {
        if(!config('mbc.subscription_enabled')) {
            return true;
        }

        // Get the current time.
        $now = Carbon::now();

        // Check if there's an active subscription for this user.
        // A subscription is considered active if:
        // - It belongs to the user.
        // - The current time is between the start and end dates of the subscription.
        return $user->subscriptions()->where(function ($query) use ($now) {
            $query->where('start_date', '<=', $now)
                ->where('end_date', '>=', $now);
        })->exists();
    }
}
