<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class NewMessage extends Controller
{
    $message = 'Hello World, Hello Gehazi';
    event(new NewMessage($message));
}
