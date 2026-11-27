<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\PushMessage;
class PushMessageController extends Controller
{
/*************  ✨ Windsurf Command ⭐  *************/
    /**
     * Display a listing of the resource.
     *
     * @return \Illuminate\Http\Response
     */
    

    public  function  index() {
        $messages = PushMessage::all();
        return view('push-messages.index', compact('messages'));
    }
    public function create() {
        return view("push-messages.create");
    }


    /**
     * Store a newly created resource in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */

    public function store(Request $request) {
        $validatedData = $request->validate([
            'message' => 'required|max:320',
            'channel'=>'required',
        ]);
        $message = $validatedData["message"];
        $channel = $validatedData["channel"];
        $pushmessage = new PushMessage();
        $user = auth()->user();
        $pushmessage->created_by = $user->id;
        $pushmessage->message = $message;
        $pushmessage->channel = $channel;
        $pushmessage->save();
        return redirect()->back()->with('success', 'message stored successfully');

    }
    public function  delete($id) {
        $message = PushMessage::find($id);
        if ($message) {
            $message->delete();
            return response()->json(['success' => 'message deleted successfully'], 200);
        }
        else {
            return response()->json(['error' => 'message not found'], 404);
        }

    }
    public function  edit($id) {
        $message = PushMessage::find($id);
        return view("push-messages.edit", ['message'=>$message]);
    }

    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'message' => 'required| max:320',
            'channel' => 'required',
        ]);

        $pushmessage = PushMessage::find($id);

        if (!$pushmessage) {
            return redirect()->back()->with('error', 'messsage not found.');
        }

        $pushmessage->message = $validatedData['message'];
        $pushmessage->channel = $validatedData['channel'];

        $pushmessage->save();

        return redirect()->back()->with('success', 'message updated successfully.');
    }

    /**
     * POST /api/app-message
     * Latest push messages for the mobile app (optionally filtered by ?channel=).
     */
    public function appMessage(Request $request) {
        $messages = PushMessage::query()
            ->when($request->filled('channel'), function ($query) use ($request) {
                $query->where('channel', $request->channel);
            })
            ->orderByDesc('created_at')
            ->limit(20)
            ->get(['id', 'message', 'channel', 'created_at']);

        return \App\Helpers\Helper::APIResponse(1, 'Messages retrieved', HTTP_OK, $messages->toArray());
    }

    /** POST /search-push-message (dashboard search box) */
    public function search(Request $request)
    {
        $searchText = (string) $request->input('searchText');

        $searchResults = PushMessage::where('message', 'LIKE', '%' . $searchText . '%')
            ->orWhere('channel', 'LIKE', '%' . $searchText . '%')
            ->paginate(6);

        return redirect()->back()->with('searchResults', $searchResults);
    }
}
