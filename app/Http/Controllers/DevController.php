<?php

namespace App\Http\Controllers;

use App\Helpers\Helper;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class DevController extends Controller
{
    public function test(Request $request) {
        $user = User::where("id", 1)->where("is_system_tester", 1)->first();
        $subscription = $user->subscriptions()->whereRaw("end_date > NOW()")->wherePivot("status", PAID)->orderBy("end_date", "DESC")->first();

        return Helper::APIResponse(1, "done", compact("subscription"));
    }
}
