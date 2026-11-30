<?php

namespace App\Http\Controllers;

use App\Models\News_Comments;
use Illuminate\Http\Request;
use App\Events\CommentUpdated;
use App\Events\FetchComments;
use Illuminate\Support\Facades\Broadcast;
use App\Events\ProgramUpdated;
use App\Helpers\Helper;
use App\Models\NewsReaction;
use App\Models\News;
use App\Services\MediaStorage;
use App\Models\NewsCommentsReaction;
use App\Models\newsComments;


class NewsController extends Controller
{
    public function __construct()
    {
        $this->middleware('auth:sanctum');
    }
    public function getNewsApi()
    {
        // Load only the counts of comments and reactions
        $news = News::withCount(['comments', 'reactions'])
            ->orderBy('created_at', 'desc')
            ->get();

        // Iterate through the news items and rename the count fields
        $news->each(function ($item) {
            $item->totalComments = $item->comments_count;
            $item->totalReactions = $item->reactions_count;

            // Remove the default 'comments_count' and 'reactions_count' fields
            unset($item->comments_count, $item->reactions_count);
        });

        // Return the response with the updated data
        return Helper::APIResponse(1, 'News retrieved successfully', HTTP_SUCCESS, $news->toArray());
    }


    public function getNewsComments(Request $request)
    {
        $validatedData = $request->validate([
            'newsId' => 'required|exists:news,id',
        ]);

        $userId = $request->user()->id;

        $comments = newsComments::with(['user' => function ($query) {
            $query->select('id', 'profile_photo_path', 'name');
        }])
            ->with(['reactions' => function ($query) {
                // Ensure the correct column name is used here
                $query->select('commentId', 'reaction', 'userId');
            }])
            ->where('newsId', $validatedData['newsId'])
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


        return Helper::APIResponse(1, 'News comments retrieved successfully', HTTP_SUCCESS, $comments->toArray());
    }


    public function getReactions(Request $request)
    {
        // Retrieve the newsId from the request body
        $newsId = $request->input('newsId');

        // If the newsId is not provided, return an error
        if (!$newsId) {
            return Helper::APIResponse(0, 'newsId is required', HTTP_BAD_REQUEST);
        }

        // Find the news item by ID, or return a 404 error if not found
        $news = News::findOrFail($newsId);

        // Load related reactions with their user (excluding comments)
        $reactions = $news->reactions()->with(['user' => function ($query) {
            $query->select('id', 'profile_photo_path', 'name');
        }])->get();

        // Map the reactions to include user data
        $response = $reactions->map(function ($reaction) {
            return [
                'id' => $reaction->id,
                'reaction' => $reaction->reaction, // The reaction type (e.g., like, love)
                'user' => $reaction->user,         // User data is loaded with each reaction
            ];
        });

        // Return the response
        return Helper::APIResponse(1, 'Reactions retrieved successfully', HTTP_SUCCESS, $response->toArray());
    }

    public function getReactionDetails($commentId)
    {
        try {
            // Fetch reactions for the specified comment
            $reactions = NewsCommentsReaction::with('user')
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



    public function reaction(Request $request)
    {
        // Validate the input data (no need for commentId validation)
        $validatedData = $request->validate([
            'commentId' => 'required|exists:news_comments,id', // Ensure the news exists
            'reaction' => 'required|string',
        ]);

        // Get the authenticated user's ID
        $userId = auth()->id();
        $commentId = $validatedData['commentId'];
        $reaction = $validatedData['reaction'];

        // Find the existing reaction for the user and news
        $existingReaction = NewsCommentsReaction::where('userId', $userId)
            ->where('commentId', $commentId)
            ->first();

        if ($existingReaction) {
            // Update the existing reaction
            $existingReaction->reaction = $reaction;
            $existingReaction->save();
        } else {
            // Create a new reaction
            $newReaction = new NewsCommentsReaction();
            $newReaction->userId = $userId;
            $newReaction->commentId = $commentId;
            $newReaction->reaction = $reaction;
            $newReaction->save();
            $existingReaction = $newReaction;
        }

        // Load the news and associated reactions
        $comments = newsComments::with(['reactions' => function ($query) {
            $query->select('commentId', 'reaction', 'userId');
        }])
            ->find($commentId);

        if (!$comments) {
            return response()->json([
                'status' => 0,
                'message' => 'Comment not found!',
                'data' => null
            ], 404);
        }

        // Count total reactions and organize them by type
        $totalReactions = $comments->reactions->count();
        $reactionCounts = $comments->reactions->groupBy('reaction')->map(function ($group) {
            return $group->count();
        });

        // User reaction
        $userReaction = $comments->reactions->firstWhere('userId', $userId);
        $userReactionType = $userReaction ? $userReaction->reaction : null;

        // Set reactionCounts to null if there are no reactions
        $reactionCounts = $reactionCounts->isEmpty() ? null : $reactionCounts;

        // Prepare the response data
        $responseData = [
            'userReaction' => $userReactionType,
            'totalReactions' => $totalReactions,
            'reactionCounts' => $reactionCounts,
        ];

        // Return the structured response
        return response()->json([
            'status' => 1,
            'data' => $responseData,
            'message' => 'Reaction sent successfully!'
        ], 200);
    }

    public function getNewsComments6(Request $request)
    {
        // Retrieve the newsId from the request body
        $newsId = $request->input('newsId');

        // If the newsId is not provided, return an error
        if (!$newsId) {
            return Helper::APIResponse(0, 'newsId is required', HTTP_BAD_REQUEST);
        }

        // Find the news item by ID, or return a 404 error if not found
        $news = News::findOrFail($newsId);

        // Load related comments with their user (excluding reactions)
        $comments = $news->comments()->with(['user' => function ($query) {
            $query->select('id', 'profile_photo_path', 'name');
        }])->get();

        // Map the comments to include user data
        $response = $comments->map(function ($comment) {
            return [
                'id' => $comment->id,
                'content' => $comment->content,
                'user' => $comment->user,  // User data is loaded with each comment
            ];
        });

        // Return the response
        return Helper::APIResponse(1, 'Comments retrieved successfully', HTTP_SUCCESS, $response->toArray());
    }

//    =====================================================================================


    //
    public function index(Request $request) {
        $search = trim((string) $request->query('q', ''));

        $newsArticles = News::withCount([
                'comments as comment_count' => function ($query) {
                    $query->whereNotNull('content');
                },
                'reactions as reaction_count',
            ])
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($q) use ($search) {
                    $q->where('title', 'LIKE', "%{$search}%")
                        ->orWhere('author', 'LIKE', "%{$search}%");
                });
            })
            ->orderBy('created_at', 'desc')
            ->paginate(12)
            ->withQueryString();

        $agg = \Illuminate\Support\Facades\DB::selectOne(sprintf(
            'SELECT (SELECT COUNT(*) FROM %s) AS articles,
                    (SELECT COUNT(*) FROM %s WHERE content IS NOT NULL) AS comments,
                    (SELECT COUNT(*) FROM %s) AS reactions',
            (new News)->getTable(), (new \App\Models\newsComments)->getTable(), (new NewsReaction)->getTable()
        ));
        $stats = ['articles' => (int) $agg->articles, 'comments' => (int) $agg->comments, 'reactions' => (int) $agg->reactions];

        return view("news.index", compact('newsArticles', 'stats', 'search'));
    }

    public function create() {
        return view("news.create");
    }
    public function store(Request $request) {
        $validatedData = $request->validate([
            'title' => 'required',
//            'subheading' => 'required',
            'content' => 'required',
            'author' => 'required',
            'attachment' => 'sometimes|max:10240',
            'attachment2' => 'sometimes|max:10240',
            'attachment3' => 'sometimes|max:10240',

        ]);
        $title = $validatedData["title"];
//        $subheading = $validatedData["subheading"];
        $content = $validatedData["content"];
        $author = $validatedData["author"];
        // Save up to three attachments; if any fails, remove the ones already saved.
        $saved = [];
        try {
            foreach (['attachment' => 'attachmentUrl', 'attachment2' => 'attachmentUrl2', 'attachment3' => 'attachmentUrl3'] as $field => $column) {
                if ($request->hasFile($field)) {
                    $saved[$column] = MediaStorage::store($request->file($field), 'news');
                }
            }
        }
        catch (\Throwable $exception) {
            array_map([MediaStorage::class, 'delete'], $saved);
            return Response::json("{$exception->getMessage()}", 400);
        }

        $news = new News();
        $user = auth()->user();
        $news->uploader = $user->id;
        $news->title = $title;
//        $news->subheading = $subheading;
        $news->content = $content;
        $news->author = $author;
        foreach ($saved as $column => $url) {
            $news->{$column} = $url;
        }
        $news->save();
        return redirect()->back()->with('success', 'News stored successfully');

    }

    public function  delete($id) {
        $news = News::find($id);
        if ($news) {
            MediaStorage::delete($news->attachmentUrl);
            MediaStorage::delete($news->attachmentUrl2);
            MediaStorage::delete($news->attachmentUrl3);
            // error_log("news " . $news);
            $news->delete();
            return response()->json(['message' => 'News deleted successfully'],200);
        }
        else {
            return response()->json(['error' => 'News not found'],404);
        }

    }

    public function  edit($id) {
        $news = News::find($id);
        return view("news.edit", compact("news"));
    }

    public function  read($id) {
        $news = News::find($id);
        $comments = $news->comments()->with('user')->paginate(10);
        return view("news.show", compact("news", "comments"));
    }

    public function loadComments($id) {
        $news = News::find($id);
        $comments = $news->comments()->with('user')->paginate(10);
        return response()->json($comments);
    }

    public function update(Request $request, $id)
    {
        $validatedData = $request->validate([
            'title' => 'required',
//            'subheading' => 'required',
            'content' => 'required',
            'author' => 'required',
            'attachment' => 'sometimes|max:10240',
            'attachment2' => 'sometimes|max:10240',
            'attachment3' => 'sometimes|max:10240',

        ]);
        $news = News::find($id);

        if (!$news) {
            return redirect()->back()->with('error', 'news not found.');
        }
        $news->title = $validatedData['title'];
//        $news->subheading = $validatedData['subheading'];
        $news->content = $validatedData['content'];
        $news->author = $validatedData['author'];

        $replaced = [];
        foreach (['attachment' => 'attachmentUrl', 'attachment2' => 'attachmentUrl2', 'attachment3' => 'attachmentUrl3'] as $field => $column) {
            if ($request->hasFile($field)) {
                $replaced[] = $news->{$column};
                $news->{$column} = MediaStorage::store($request->file($field), 'news');
            }
        }

        $news->save();
        array_map([MediaStorage::class, 'delete'], $replaced);

        return redirect()->back()->with('success', 'news updated successfully.');
    }

    public function search(Request $request)
    {
        // Search now lives on the index as ?q= so results can be paginated and bookmarked.
        return redirect()->route('news', ['q' => $request->input('searchText')]);
    }

    public function  approve($id) {

        if (UserSession::PrimaryRole() != "News Editor") {

            return response()->json(['error' => 'you are not allowed to approve news'], 404);
        }
        $news = News::find($id);
        if ($news) {
            $news->status = "approved";
            $news->save();
            return response()->json(['message' => 'News article approved!'],200);
        }
        else {
            return response()->json(['error' => 'News not found'],404);
        }

    }

}