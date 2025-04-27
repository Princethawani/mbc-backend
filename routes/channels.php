<?php

use Illuminate\Support\Facades\Broadcast;

/*
|--------------------------------------------------------------------------
| Broadcast Channels
|--------------------------------------------------------------------------
|
| Here you may register all of the event broadcasting channels that your
| application supports. The given channel authorization callbacks are
| used to check if an authenticated user can listen to the channel.
|
*/

// Broadcast::channel('live-stream', function ($user) {
//     return $user; // You may need to customize the authentication or authorization logic here
// });

Broadcast::channel('live-stream', function () {
    return true; // You can add any necessary authentication or authorization logic here
});

Broadcast::channel('App.Models.User.{id}', function ($user, $id) {
    return (int) $user->id === (int) $id;
});

Broadcast::channel('comment.{userId}', function ($user, $userId) {
    return true;
});
