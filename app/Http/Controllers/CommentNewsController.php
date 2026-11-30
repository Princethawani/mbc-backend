<?php

namespace App\Http\Controllers;

use Exception;
use App\Models\News;
use App\Helpers\Helper;
use App\Models\newsComments;
use App\Models\NewsReaction;
use Illuminate\Http\Request;
use App\Events\FetchComments;
use App\Events\CommentUpdated;
use App\Events\ProgramUpdated;
use App\Models\News_Comments;  
use Illuminate\Support\Facades\Broadcast;


class CommentNewsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }


        /**
         * Commentor Prince Thawani
         * Store a newly created comment in storage.
         *
         * @param  \Illuminate\Http\Request  $request
         * @return \Illuminate\Http\Response
         */

    public function store(Request $request)
    {
        // Validate the input data
        $validatedData = $request->validate([
            'newsId' => 'required',
            'content' => 'required',
        ]);

        $unwantedWords = \DB::table('unwanted_comment_words')->pluck('word')->toArray();

        // Check if any of the unwanted words appear in the content
        $contentWords = explode(' ', strtolower($validatedData['content'])); // Convert content to an array of words and make it lowercase
        $containsUnwantedWord = false;


        foreach ($contentWords as $word) {
            if (in_array(strtolower($word), $unwantedWords)) {
                $containsUnwantedWord = true;
                break;
            }
        }
//        dd($containsUnwantedWord);


        if ($containsUnwantedWord) {
            return Helper::APIResponse(0, 'Your comment contains inappropriate words and cannot be posted.', HTTP_FAILED);
        }

        $comment = new newsComments();

        // Use the authenticated user's ID
        $comment->userId = auth()->id();
        $comment->newsId = $validatedData['newsId'];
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

        return Helper::APIResponse(1, 'Comment on news sent!', HTTP_SUCCESS, $response->toArray());
    }




    /**
     * Handles a reaction to a news article.
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */

    public function reaction(Request $request)
    {
        // Validate the input data (no need for commentId validation)
        $validatedData = $request->validate([
            'newsId' => 'required|exists:news,id', // Ensure the news exists
            'reaction' => 'required|string',
        ]);

        // Get the authenticated user's ID
        $userId = auth()->id();
        $newsId = $validatedData['newsId'];
        $reaction = $validatedData['reaction'];

        // Find the existing reaction for the user and news
        $existingReaction = NewsReaction::where('userId', $userId)
            ->where('newsId', $newsId)
            ->first();

        if ($existingReaction) {
            // Update the existing reaction
            $existingReaction->reaction = $reaction;
            $existingReaction->save();
        } else {
            // Create a new reaction
            $newReaction = new NewsReaction();
            $newReaction->userId = $userId;
            $newReaction->newsId = $newsId;
            $newReaction->reaction = $reaction;
            $newReaction->save();
            $existingReaction = $newReaction;
        }

        // Load the news and associated reactions with user details
        $news = News::with(['reactions' => function ($query) {
            $query->select('newsId', 'reaction', 'userId');
        }, 'reactions.user' => function ($query) {
            $query->select('id', 'name', 'profile_photo_path');
        }])
            ->whereIn('approval_status', \App\Services\Approvals::VISIBLE_IN_APP)
            ->find($newsId);

        if (!$news) {
            return response()->json([
                'status' => 0,
                'message' => 'News not found!',
                'data' => null
            ], 404);
        }

        // Count total reactions and organize them by type
        $totalReactions = $news->reactions->count();
        $reactionCounts = $news->reactions->groupBy('reaction')->map(function ($group) {
            return $group->count();
        });

        // User reaction
        $userReaction = $news->reactions->firstWhere('userId', $userId);
        $userReactionType = $userReaction ? $userReaction->reaction : null;

        // Set reactionCounts to null if there are no reactions
        $reactionCounts = $reactionCounts->isEmpty() ? null : $reactionCounts;

        // Prepare the response data with user details and reactions
        $responseData = [
            [
                'news_id' => $news->id,
                'userReaction' => $userReactionType,
                'totalReactions' => $totalReactions,
                'reactionCounts' => $reactionCounts,
                'user' => [
                    'id' => $news->reactions->first()->user->id,
                    'name' => $news->reactions->first()->user->name,
                    'profile_photo_path' => $news->reactions->first()->user->profile_photo_path
                ]
            ]
        ];

        // Return the structured response
        return response()->json([
            'status' => 1,
            'data' => $responseData,
            'msg' => 'Reaction sent successfully!'
        ], 200);
    }


/**
 * Commentor Prince Thawani
 * Retrieves the reactions associated with a given news item.
 *
 * @param int $newsId The ID of the news item for which to fetch reactions.
 * @return \Illuminate\Http\JsonResponse A JSON response containing the status, message, and list of reactions
 *         with user details, or an error message if fetching fails.
 */

    public function getReactions($newsId)
    {
        try {
            // Fetch reactions for the specified comment
            $reactions = NewsReaction::with('user')
                ->where('newsId', $newsId)
                ->get(['id', 'userId', 'reaction']);

            // Map the reactions and include user details
            $response = $reactions->map(function ($reaction) {
                return [
                    'userId' => $reaction->userId,
                    'reaction' => $reaction->reaction,
                    'name' => $reaction->user ? $reaction->user->name : 'Unknown',
                ];
            });

            // Return the response with status and message
            return Helper::APIResponse(1, 'Reactions fetched successfully', HTTP_SUCCESS, $response->toArray());

        } catch (Exception $exception) {
            // In case of an error, return an error response
            return Helper::APIResponse(0, 'Failed to fetch reactions', HTTP_FAILED, ['errors' => $exception->getMessage()]);
        }
    }

    // public function getNewsReactions($newsId)
    // {
    //     // Retrieve the news with all its reactions and users
    //     $news = News::with(['reactions.user'])->where('id', $newsId)->first();
    //     if (!$news) {
    //         return response()->json([
    //             'status' => 0,
    //             'message' => 'News not found!',
    //             'data' => null
    //         ], 404);
    //     }
    
    //     // Count total reactions and organize them by type
    //     $totalReactions = $news->reactions->count();
    //     $reactionCounts = $news->reactions->groupBy('reaction')->map->count();
        
    
    //     // Prepare the response data with all reactions
    //     $responseData = [
    //         // 'totalReactions' => $totalReactions,
    //         // 'reactionCounts' => $reactionCounts->isEmpty() ? null : $reactionCounts,
    //         'reactions' => $news->reactions->map(function ($reaction) {
    //             return [
    //                 'userReaction' => $reaction->reaction,
    //                 'user' => [
    //                     'id' => $reaction->user->id,
    //                     'name' => $reaction->user->name,
    //                     'profile_photo_path' => $reaction->user->profile_photo_path
    //                 ]
    //             ];
    //         })
    //     ];
    
    //     // Return the structured response
    //     return response()->json([
    //         'status' => 1,
    //         'data' => $responseData, // Fix: Removed extra array wrapping
    //         'msg' => 'Reactions retrieved successfully!'
    //     ], 200);
    // }

    
    
    
    
/*************  ✨ Codeium Command ⭐  *************/
   

    /**
     * Commentor Prince Thawani
     * Retrieves all reactions for a given news item.
     *
     * @param int $newsId The ID of the news item.
     *
     * @return \Illuminate\Http\JsonResponse
     */

    public function getNewsReactions($newsId)
    {
        // Retrieve the news with all its reactions and users
        $news = News::with(['reactions.user'])->where('id', $newsId)->first();
        if (!$news) {
            return response()->json([
                'status' => 0,
                'message' => 'News not found!',
                'data' => null
            ], 404);
        }

        // Prepare the response data with all reactions
        $responseData = [
            'reactions' => $news->reactions->map(function ($reaction) {
                return [
                    'user' => [
                        'id' => $reaction->user->id,
                        'name' => $reaction->user->name,
                        'profile_photo_path' => $reaction->user->profile_photo_path
                    ],
                    'userReaction' => $reaction->reaction
                ];
            })->values() // Ensure a sequential array
        ];

        // Return the structured response
        return response()->json([
            'status' => 1,
            'data' => $responseData,
            'msg' => 'Reactions retrieved successfully!'
        ], 200);
    }

    


    public function reply(Request $request)
    {
        $validatedData = $request->validate([
            'newsId' => 'required',
            'content' => 'required',
            'parentId' => 'required|exists:comments,id',
        ]);

        $news_comments = new News_Comment();
        $news_comments->userId = auth()->id();
        $news_comments->newsId = $validatedData['newsId'];
        $news_comments->content = $validatedData['content'];
        $news_comments->parentId = $validatedData['parentId'];

        $news_comments->save();

        // Eager load the 'user' relationship
        $news_comments->load('user');

        // Broadcast the FetchComments event
        event(new FetchComments([$news_comments]));

        return response()->json(['message' => 'Reply sent!']);
    }

}
