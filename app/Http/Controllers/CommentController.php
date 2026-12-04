<?php

namespace App\Http\Controllers;

use App\Models\Comment;
use App\Models\Reply;
use App\Events\CommentPosted;
use App\Models\Reaction;
use Illuminate\Http\Request;
use App\Events\CommentUpdated;
use App\Events\FetchComments;
use Illuminate\Support\Facades\Broadcast;
use App\Events\ProgramUpdated;
use App\Helpers\Helper;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\DB;
use App\Models\DeletedComment;


use App\Exports\ProgramsExport;
use Maatwebsite\Excel\Facades\Excel;

class CommentController extends Controller
{       
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }


    public function exportToExcel()
    {
        // Export the data using the ProgramsExport class
        return Excel::download(new ProgramsExport, 'programs_with_most_comments.xlsx');
    }




    /**
     * Store a newly created comment in storage.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return \Illuminate\Http\Response
     */
    public function store(Request $request)
    {
        // Validate the input data
        $validatedData = $request->validate([
            'programId' => 'required|exists:live_stream_settings,programId',
            'content' => 'required',
        ]);

        $unwantedWords = \DB::table('unwanted_comment_words')->pluck('word')->toArray();

        // Check if any of the unwanted words appear in the content
        $contentWords = explode(' ', strtolower($validatedData['content'])); // Convert content to an array of words and make it lowercase
        $containsUnwantedWord = false;
        // dd($contentWords);


        foreach ($contentWords as $word) {
            if (in_array(strtolower($word), $unwantedWords)) {
                $containsUnwantedWord = true;
                break;
            }
        }

        if ($containsUnwantedWord) {
            return Helper::APIResponse(0, 'Your comment contains inappropriate words and cannot be posted.', HTTP_BAD_REQUEST);
        }

        $comment = new Comment();
        $comment->userId = auth()->id();
        $comment->programId = $validatedData['programId'];
        $comment->content = $validatedData['content'];

        $comment->save();

        $comment->load(['user' => function ($query) {
            $query->select('id', 'profile_photo_path', 'name');
        }]);

        // Trigger the CommentPosted event to broadcast the comment
        // broadcast(new CommentPosted($comment));

        $userId = auth()->id();

        $response = collect([$comment])->map(function ($comment) use ($userId) {
            // Count total reactions and organize them by type
            $totalReactions = $comment->reactions->count();
            $reactionCounts = $comment->reactions->groupBy('reaction')->map(function ($group) {
                return $group->count();
            });

            // User reaction
            $userReaction = $comment->reactions->firstWhere('userId', $userId);
            $userReactionType = $userReaction ? $userReaction->reaction : null;

            $reactionCounts = $reactionCounts->isEmpty() ? null : $reactionCounts;

            return [
                'userReaction' => $userReactionType,
                'id' => $comment->id,
                'content' => $comment->content,
                'user' => $comment->user,
                'totalReactions' => $totalReactions,
                'reactionCounts' => $reactionCounts,
            ];
        });

        return Helper::APIResponse(1, 'Comment sent!', HTTP_SUCCESS, $response->toArray());
    }


    public function store1(Request $request)
    {
        // Validate the input data
        $validatedData = $request->validate([
            'programId' => 'required|exists:live_stream_settings,programId', //'required|exists:live_stream_settings,id'
            'content' => 'required',
        ]);

        $comment = new Comment();

        // Use the authenticated user's ID
        $comment->userId = auth()->id();
        $comment->programId = $validatedData['programId'];
        $comment->content = $validatedData['content'];

        // Save the comment
        $comment->save();

        // Load related user and reactions
        $comment->load(['user' => function ($query) {
            $query->select('id', 'profile_photo_path', 'name');
        }]);

        // Trigger the CommentPosted event to broadcast the comment
//        broadcast(new CommentPosted($comment));

        $userId = auth()->id(); // Get the authenticated user's ID

        $response = collect([$comment])->map(function ($comment) use ($userId) {
            // Count total reactions and organize them by type
            $totalReactions = $comment->reactions->count();
            $reactionCounts = $comment->reactions->groupBy('reaction')->map(function ($group) {
                return $group->count();
            });

            // User reaction
            $userReaction = $comment->reactions->firstWhere('userId', $userId);
            $userReactionType = $userReaction ? $userReaction->reaction : null;

            $reactionCounts = $reactionCounts->isEmpty() ? null : $reactionCounts;

            return [
                'userReaction' => $userReactionType,
                'id' => $comment->id,
                'content' => $comment->content,
                'user' => $comment->user,
                'totalReactions' => $totalReactions,
                'reactionCounts' => $reactionCounts,
            ];
        });

        return Helper::APIResponse(1, 'Comment sent!', HTTP_SUCCESS, $response->toArray());
    }




    /**
     * Summary of update
     * @param \Illuminate\Http\Request $request
     * @param mixed $id
     * @return \Illuminate\Http\JsonResponse
     */

    public function reaction(Request $request)
    {
        // Validate the input data (no need for userId validation)
        $validatedData = $request->validate([
            'commentId' => 'required|exists:comments,id',
            'reaction' => 'required|string',
        ]);

        // Get the authenticated user's ID
        $userId = auth()->id();
        $commentId = $validatedData['commentId'];
        $reaction = $validatedData['reaction'];

        // Find the existing reaction for the user and comment
        $existingReaction = Reaction::where('userId', $userId)
            ->where('commentId', $commentId)
            ->first();

        if ($existingReaction) {
            // Update the existing reaction
            $existingReaction->reaction = $reaction;
            $existingReaction->save();
        } else {
            // Create a new reaction
            $newReaction = new Reaction();
            $newReaction->userId = $userId;
            $newReaction->commentId = $commentId;
            $newReaction->reaction = $reaction;
            $newReaction->save();
            $existingReaction = $newReaction;
        }

        // Load the associated comment and user data
        $comment = Comment::with(['user' => function ($query) {
            $query->select('id', 'profile_photo_path', 'name');
        }])
            ->with(['reactions' => function ($query) {
                $query->select('commentId', 'reaction', 'userId');
            }])
            ->find($commentId);

        if (!$comment) {
            return response()->json(['message' => 'Comment not found!'], 404);
        }

        // Count total reactions and organize them by type
        $totalReactions = $comment->reactions->count();
        $reactionCounts = $comment->reactions->groupBy('reaction')->map(function ($group) {
            return $group->count();
        });

        // User reaction
        $userReaction = $comment->reactions->firstWhere('userId', $userId);
        $userReactionType = $userReaction ? $userReaction->reaction : null;

        // Set reactionCounts to null if there are no reactions
        $reactionCounts = $reactionCounts->isEmpty() ? null : $reactionCounts;

        // Return the response in the same structure as fetchComments
        $response = [
            'userReaction' => $userReactionType,
            'id' => $comment->id,
            'content' => $comment->content,
            'user' => $comment->user,
            'totalReactions' => $totalReactions,
            'reactionCounts' => $reactionCounts,
        ];

        return Helper::APIResponse(1, 'Reaction sent!', HTTP_SUCCESS, $response);

    }



      
    public function fetchComments(Request $request)
    {
        $validatedData = $request->validate([
            'programId' => 'required|exists:live_stream_settings,programId',
        ]);


        $userId = $request->user()->id;

        $comments = Comment::with(['user' => function ($query) {
            $query->select('id', 'profile_photo_path', 'name');
        }])
            ->with(['reactions' => function ($query) {
                // Ensure the correct column name is used here
                $query->select('commentId', 'reaction', 'userId');
            }])
            ->where('programId', $validatedData['programId'])
            ->get();

        //  comments with reaction
        $comments = $comments->map(function ($comment) use ($userId) {
            // Count total reactions and organize them by type
            $totalReactions = $comment->reactions->count();
            $reactionCounts = $comment->reactions->groupBy('reaction')->map(function ($group) {
                return $group->count();
            });

            //user reaction
            $userReaction = $comment->reactions->firstWhere('userId', $userId);
            $userReactionType = $userReaction ? $userReaction->reaction : null;

            $reactionCounts = $reactionCounts->isEmpty() ? null : $reactionCounts;

            return [
                'userReaction' => $userReactionType,
                'id' => $comment->id,
                'content' => $comment->content,
                'user' => $comment->user,
                'totalReactions' => $totalReactions,
                'reactionCounts' => $reactionCounts,
            ];
        });

//        event(new FetchComments($comments->toArray()));

        return Helper::APIResponse(1, 'Comments retrieved successfully', HTTP_SUCCESS, $comments->toArray());
    }

//get details of reactions against user
    public function getReactions1($commentId)
    {
        $reactions = Reaction::with('user')
            ->where('commentId', $commentId)
            ->get(['id', 'userId', 'reaction']);

        $response = $reactions->map(function ($reaction) {
            return [
                'userId' => $reaction->userId,
                'reaction' => $reaction->reaction,
                'name' => $reaction->user ? $reaction->user->name : 'Unknown',
                'profile_photo_path' => $reaction->user ? $reaction->user->dob : null,  // User profile photo path

            ];
        });

        return Helper::APIResponse(1, 'Reactions retrieved successfully', HTTP_SUCCESS, $response);
    }


    public function getReactions($commentId)
    {
        try {
            // Fetch reactions for the specified comment
            $reactions = Reaction::with('user')
                ->where('commentId', $commentId)
                ->get(['id', 'userId', 'reaction']);

            // Map the reactions and include user details
            $response = $reactions->map(function ($reaction) {
                return [
                    'userId' => $reaction->userId,
                    'reaction' => $reaction->reaction,
                    'name' => $reaction->user ? $reaction->user->name : 'Unknown',
                    'profile_photo_path' => $reaction->user ? $reaction->user->profile_photo_path : null,

                ];
            });

            // Return the response with status and message
            return Helper::APIResponse(1, 'Reactions fetched successfully', HTTP_SUCCESS, $response->toArray());

        } catch (Exception $exception) {
            // In case of an error, return an error response
            return Helper::APIResponse(0, 'Failed to fetch reactions', HTTP_FAILED, ['errors' => $exception->getMessage()]);
        }
    }



    /**
     * Create a reply to an existing comment.
     * 
     * This endpoint takes in the authenticated user's ID, the comment ID being replied to, and the content of the reply.
     * It then creates a new Reply in the database and broadcasts the FetchComments event.
     * 
     * @param Request $request Request containing the user ID, comment ID, and content.
     * @return \Illuminate\Http\JsonResponse Json response containing a success message.
     */

    public function reply(Request $request)
    {
        $validatedData = $request->validate([
            'commentId' => 'required|exists:comments,id',
            'content' => 'required',
        ]);

        $reply = new Reply();
        // Always use the authenticated user; a client-supplied userId is ignored
        $reply->userId = auth()->id();
        $reply->commentId = $validatedData['commentId'];
        $reply->content = $validatedData['content'];

        $reply->save();

        // Eager load the 'user' relationship
        $reply->load('user');

        // Broadcast the FetchComments event
//        event(new FetchComments([$reply]));

        return response()->json(['message' => 'Reply sent!']);
    }

//checking whether users has reacted to a comment or not
    public function getUserReactionStatus($commentId, Request $request)
    {
        // Get the logged-in user ID
        $userId = $request->user()->id;

        // Check if the user has reacted to the comment
        $reaction = Reaction::where('userId', $userId)
            ->where('commentId', $commentId)
            ->first();

        if ($reaction) {
            return response()->json([
                'hasReacted' => true,
                'reaction' => $reaction->reaction,
            ]);
        } else {
            return response()->json([
                'hasReacted' => false,
                'reaction' => null,
            ]);
        }
    }

//count reactions grouped by type of reaction
    public function getReactionCount($commentId)
    {
        $reactionCounts = Reaction::where('commentId', $commentId)
            ->select('reaction', DB::raw('count(*) as count'))
            ->groupBy('reaction')
            ->get();

        return response()->json($reactionCounts);
    }




    public function index(Request $request)
    {
        $search = $request->input('search');

        // Modify the query to count comments per program
        $query = DB::table('comments')
            ->join('live_stream_settings', 'comments.programid', '=', 'live_stream_settings.programId')
            ->join('users', 'comments.userId', '=', 'users.id')
            ->select(
                'comments.programid',
                'live_stream_settings.channel',
                'live_stream_settings.programId',
                DB::raw('COUNT(comments.id) as comment_count')
            )
            ->groupBy('comments.programid', 'live_stream_settings.channel', 'live_stream_settings.programId')
            ->orderByDesc('comment_count'); // Get programs with the most comments

        // Apply search filter if provided
        if ($search) {
            $query->where('live_stream_settings.channel', 'LIKE', "%{$search}%");
        }

        $programsWithMostComments = $query->get();

        // Return the data to the Blade view
        return view('programs.usercomments', compact('programsWithMostComments', 'search'));
    }

    public function showComments($programId)
    {
        // Fetch the comments for the program
        $comments = DB::table('comments')
            ->join('users', 'comments.userId', '=', 'users.id')
            ->where('comments.programid', '=', $programId)
            ->select('comments.id', 'users.name as user_name', 'comments.content', 'comments.created_at')
            ->orderBy('comments.created_at', 'desc')
            ->get();

        return response()->json($comments);
    }

	public function getComments($programid)
{
    // Fetch comments for a program
    $getComments = DB::table('comments')
        ->join('programs', 'comments.programid', '=', 'programs.id')
        ->join('users', 'comments.userId', '=', 'users.id')
        ->select('comments.programid', 'comments.content', 'programs.title', 'users.name as user_name', 'comments.created_at')
        ->where('comments.programid', '=', $programid)
        ->orderBy('comments.created_at', 'desc')
        ->get();

    // Return the comments as a JSON response ({data: [...]}, as the programs page expects)
    return response()->json(['data' => $getComments]);
}


    
//    public function getComments($programid)
  //  {
        // Fetch comments for a program
    //    $getComments = DB::table('comments')
      //      ->join('programs', 'comments.programid', '=', 'programs.id')
        //    ->join('users', 'comments.userId', '=', 'users.id')
          //  ->select('comments.programid', 'comments.content', 'programs.title', 'users.name as user_name', 'comments.created_at')
           // ->where('comments.programid', '=', $programid)
           // ->orderBy('comments.created_at', 'desc')
           // ->get();
    
        // Return the data to the Blade view
   //     return view('programs.usercomments', compact('getComments'));
   // }
    

   
    
    // public function destroy($id)
    // {
    //     $comment = Comment::find($id);
    

    //     if (!$comment) {
    //         return response()->json([
    //             'message' => 'Comment not found!'
    //         ], 404);
    //     }

    //     //Check if the user is authorised  to delete comments (this can be added later but its optional)
    //     // if (auth()->id() !== $comments->userId) {
    //     //     return response()->json([
    //     //         'message' => 'Unauthorized'
    //     //     ], 403);
    //     // }

    //     // Store the deleted comment in the 'deleted_comments' table
    //     DeletedComment::create([
    //         'comment_id' => $comment->id,
    //         'user_id' => $comment->user_id,
    //         'content' => $comment->content,
    //         'deleted_at' => now(),
    //     ]);
        

    //     // Delete the original comment
    //     $comment->delete();

    //     return response()->json([
    //         'message' => 'Comment deleted successfully'
    //     ], 200);
    
    // }

    /**
     * BY PRINCE THAWANI
     * Remove the specified comment from storage.
     *
     * @param  int  $id  The ID of the comment to be deleted
     * @return \Illuminate\Http\Response
    */
    // public function destroy($id)
    // {
    //     $comment = Comment::find($id);

    //     if (!$comment) {
    //         return response()->json([
    //             'message' => 'Comment not found!'
    //         ], 404);
    //     }
        
    //         // Store the deleted comment in the 'deleted_comments' table
    //         DB::table('deleted_comments')->updateOrInsert(
    //             ['comment_id' => $comment->id,],
    //             [
    //             'user_id' => $comment->userId,  
    //             'content' => $comment->content,
    //             'deleted_at' => now(),
    //         ]);

    //         // Delete the original comment
    //         $comment->delete();

    //         return response()->json([
    //             'message' => 'Comment deleted successfully'
    //         ], 200);

    // }

  

    // use Illuminate\Support\Facades\DB;

    public function destroy($id)
    {
        $comment = Comment::find($id);
    
        if (!$comment) {
            return response()->json([
                'message' => 'Comment not found!'
            ], 404);
        }

        // Only the comment owner or staff (non mobile-app roles) may delete a comment
        $user = auth()->user();
        $isOwner = $user && (int) $comment->userId === (int) $user->id;
        $isStaff = $user && ((int) $user->role === 4
            || $user->getRoleNames()->diff(['Mobile App User'])->isNotEmpty());

        if (!$isOwner && !$isStaff) {
            return response()->json([
                'status' => 0,
                'msg' => 'You are not allowed to delete this comment'
            ], 403);
        }
    
        try {
            $this->archiveAndDelete($comment, $isOwner ? null : (int) $user->id);

            return response()->json([
                'status' => 1,
                'msg' => 'Comment deleted successfully'
            ], 200);

        } catch (\Exception $e) {
            \Log::error('Failed to delete comment: ' . $e->getMessage());
            return response()->json([
                'status' => 0,
                'msg' => 'Failed to delete comment'
            ], 500);
        }
    }

    /**
     * Portal: an admin removes a comment (Comments page → View → Delete).
     * The comment is kept in deleted_comments and the removal goes in the activity log.
     */
    public function adminDestroy(Request $request, $id)
    {
        $comment = Comment::with('user:id,name')->find($id);
        if (!$comment) {
            return response()->json(['error' => 'This comment was already deleted.'], 404);
        }

        $this->archiveAndDelete($comment, (int) $request->user()->id);

        $author = optional($comment->user)->name ?: 'a viewer';
        \App\Services\AuditLog::record('comments', 'deleted',
            "Deleted a comment by {$author} on program #{$comment->programId}: \"" . \Illuminate\Support\Str::limit($comment->content, 80) . '"',
            'comment', $comment->id, null, [], ['content' => $comment->content, 'author_id' => $comment->userId]);

        return response()->json(['message' => 'Comment deleted.']);
    }

    /** Copy a comment to deleted_comments, then remove it with its replies and reactions. */
    private function archiveAndDelete(Comment $comment, ?int $deletedBy): void
    {
        $archive = [
            'comment_id' => $comment->id,
            'user_id'    => $comment->userId,
            'content'    => $comment->content,
            'deleted_at' => now(),
            'created_at' => now(),
            'updated_at' => now(),
        ];
        // deleted_by arrives with migration 2026_12_03_000000; keep working if it hasn't run yet.
        if (\Illuminate\Support\Facades\Schema::hasColumn('deleted_comments', 'deleted_by')) {
            $archive['deleted_by'] = $deletedBy;
        }

        DB::transaction(function () use ($comment, $archive) {
            DB::table('deleted_comments')->insert($archive);

            DB::table('replies')->where('commentId', $comment->id)->delete();
            DB::table('reactions')->where('commentId', $comment->id)->delete();
            $comment->delete();
        });
    }
}

//  // Update or insert session data
//  DB::table('sessions')->updateOrInsert(
//     ['user_id' => $user->id],
//     [
//         'ip_address' => $request->ip(),
//         'user_agent' => $request->header('User-Agent'),
//         'payload' => json_encode($request->all()),
//         'last_activity' => now()->timestamp // Storing Unix timestamp for consistency
//     ]
// );
  
