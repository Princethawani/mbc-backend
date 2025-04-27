<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PromoAdvert;
use App\Helpers\Helper;


class AdvertController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function index()
{
    // Get the current date and time
    $currentDateTime = now(); // This uses Laravel's Carbon library for working with dates and times

    $promoAdverts = PromoAdvert::select('id', 'title', 'videoUrl')
        ->where('startDate', '<=', $currentDateTime)
        ->where('endDate', '>=', $currentDateTime)
        ->get();

    // Get the APP_URL from the environment
    $appUrl = env('APP_URL');

    // Append the APP_URL to each video's URL
    foreach ($promoAdverts as $advertisement) {
        $advertisement->videoUrl = rtrim($appUrl,'/') . '/' . ltrim($advertisement->videoUrl, '/');
    }

    return Helper::APIResponse(1, 'Adverts retrieved successfully', HTTP_SUCCESS, $promoAdverts->toArray());



}

    /**
     * Show the form for creating a new resource.
     *
     * @return \Illuminate\Http\Response
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        //
    }

    /**
     * Display the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function show($id)
    {
        //
    }

    /**
     * Show the form for editing the specified resource.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function edit($id)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function update(Request $request, $id)
    {
        //
    }

    /**
     * Remove the specified resource from storage.
     *
     * @param  int  $id
     * @return \Illuminate\Http\Response
     */
    public function destroy($id)
    {
        //
    }
}
