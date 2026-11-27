<?php

namespace App\Http\Controllers;

use App\Models\TV_Comments;
use Illuminate\Http\Request;  
use App\Events\CommentUpdated;
use App\Events\FetchComments;
use Illuminate\Support\Facades\Broadcast;
use App\Events\ProgramUpdated;  

class CommentTVController extends Controller 
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    
    public function store(Request $request)
    {
        $validatedData = $request->validate([
            'programId' => 'required',
            'content' => 'required',
        ]);

        $comment = new TV_Comments();
        // Always use the authenticated user; a client-supplied userId is ignored
        $comment->userId = auth()->id();
        $comment->programId = $validatedData['programId']; 
        $comment->content = $validatedData['content'];
  
        $comment->save();  

        // Eager load the 'user' relationship
        $comment->load('user');

        // Broadcast the FetchComments event
        event(new FetchComments([$comment]));

        return response()->json(['message' => 'Comment sent!']);
    }

    // public function reply(Request $request)
    // {
    //     $validatedData = $request->validate([
    //         'userId' => 'required',
    //         'programId' => 'required',  
    //         'content' => 'required',
    //         'parentId' => 'required|exists:comments,id',
    //     ]);

    //     $comment = new TV_Comments();
    //     $comment->userId = $validatedData['userId'];
    //     $comment->programId = $validatedData['programId'];
    //     $comment->content = $validatedData['content'];
    //     $comment->parentId = $validatedData['parentId'];

    //     $comment->save();

    //     // Eager load the 'user' relationship
    //     $comment->load('user');

    //     // Broadcast the FetchComments event
    //     event(new FetchComments([$comment]));

    //     return response()->json(['message' => 'Reply sent!']);
    // }

    public function reaction(Request $request)
    {
    $validatedData = $request->validate([
        'userId' => 'required',
        'programId' => 'required',
        'parentId' => 'required',
        'reactionId' => 'required|integer',
    ]);

    $userId = $validatedData['userId'];
    $parentId = $validatedData['parentId'];
    $reactionId = $validatedData['reactionId'];

    // Find the existing reaction for the user and parent comment
    $existingReaction = TV_Comments::where('userId', $userId)
        ->where('parentId', $parentId)
        ->first();

    if ($existingReaction) {
        // Update the existing reaction
        $existingReaction->reactionId = $reactionId;
        $existingReaction->save();

        // Eager load the 'user' relationship
        $existingReaction->load('user');

        // Broadcast the FetchComments event
        event(new ProgramUpdated([$existingReaction]));
    } else {   
        // Create a new reaction
        $reaction = new TV_Comments();
        $reaction->userId = $userId;
        $reaction->programId = $validatedData['programId'];
        $reaction->parentId = $parentId;
        $reaction->reactionId = $reactionId;

        $reaction->save();

        // Eager load the 'user' relationship
        $reaction->load('user');

        // Broadcast the FetchComments event
        event(new ProgramUpdated([$reaction]));
    }

    return response()->json(['message' => 'Reaction sent!']);
    }
}
