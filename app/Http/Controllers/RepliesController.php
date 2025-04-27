<?php

namespace App\Http\Controllers;

use App\Models\Radio_Comments;
use App\Models\RadioStreamProgram;
use Illuminate\Http\Request;
use App\Events\CommentUpdated;  
use App\Events\FetchComments;  
use App\Events\ProgramUpdated;  

class RepliesController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }

    public function index(Request $request, $programId)
    {   

        
        $userId = $request->input('userId');

        $latestProgram = RadioStreamProgram::latest('created_at')->first();
        $latestProgramId = $latestProgram->id;

        if ($latestProgramId != $programId) {
            // Update the program ID to the latest one
            $programId = $latestProgramId;

            // Broadcast the program update
            $programData = [
                'programId' => $latestProgram->id,
                'programName' => $latestProgram->name,
                // Add any other relevant program data you want to broadcast
            ];
            broadcast(new ProgramUpdated($programData))->toOthers();
        }

        // Fetch the latest program data again
        $latestProgram = RadioStreamProgram::find($programId);

        $comments = Radio_Comments::with('user', 'replies', 'reactions')
            ->where('programId', $programId)
            ->whereNull('parentId')
            ->get();

        $result = [];

        foreach ($comments as $comment) {
            $commentData = [
                'commentId' => $comment->id,
                'userId' => $comment->userId,
                'userName' => $comment->user->name,
                'programId' => $comment->programId,
                'content' => $comment->content,
                'replies' => [],
                'reactions' => [],
            ];

            // Check if the comment has replies
            if ($comment->replies) {
                foreach ($comment->replies as $reply) {
                    $commentData['replies'][] = [
                        'replyId' => $reply->id,
                        'userId' => $reply->userId,
                        'userName' => $reply->user->name,
                        'programId' => $reply->programId,
                        'content' => $reply->content,
                    ];
                }
            }

            if ($comment->reactions) {
                foreach ($comment->reactions as $reaction) {
                    $reactionData = [  
                        'reactionId' => $reaction->id,
                        'userId' => $reaction->userId,
                        'userName' => $reaction->user->name,
                        'programId' => $reaction->programId,
                        'parentId' => $reaction->parentId,
                        'reactionId' => $reaction->reactionId,
                    ];

                    // Check if the user ID matches the reaction's user ID
                    if ($userId && $userId == $reaction->userId) {
                        $commentData['userReaction'] = $reactionData;
                    }

                    $commentData['reactions'][] = $reactionData;
                }
            }

            $result[] = $commentData;
        }

        $programData = [
            'programId' => $latestProgram->id,
            'programName' => $latestProgram->name,
            // Add any other relevant program data you want to broadcast
        ];

        broadcast(new ProgramUpdated($programData))->toOthers();
        broadcast(new FetchComments($result))->toOthers();

        return response()->json($result);

    }
}    