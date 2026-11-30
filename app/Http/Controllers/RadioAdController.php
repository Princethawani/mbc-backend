<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\RadioAdvert;

class RadioAdController extends Controller
{
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
        public function index()
    {
        {
            $RadioAdvert = RadioAdvert::select('id', 'title', 'audioUrl')
                ->whereIn('approval_status', \App\Services\Approvals::VISIBLE_IN_APP)
                ->get()
                ->map(fn ($ad) => ['id' => $ad->id, 'title' => $ad->title, 'audioUrl' => $ad->audioUrl, 'videoUrl' => $ad->audioUrl]);

        return response()->json([
            'data' => $RadioAdvert,
        ]);
        }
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
