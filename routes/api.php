<?php

use App\Http\Controllers\AdvertController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\ProgramCommentsController;
use App\Http\Controllers\CommentNewsController;
use App\Http\Controllers\CommentTVController;
use App\Http\Controllers\DeleteAccountController;
use App\Http\Controllers\GeneralController;
use App\Http\Controllers\LiveStreamController;
use App\Http\Controllers\LiveTVController;
use App\Http\Controllers\NewsController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\ProgramAppController;
use App\Http\Controllers\ProgramController;
use App\Http\Controllers\PushMessageController;
use App\Http\Controllers\RadioAdController;
use App\Http\Controllers\RadioController;
use App\Http\Controllers\RadioProgramStreamController;
use App\Http\Controllers\RepliesController;
use App\Http\Controllers\RepliesNewsController;
use App\Http\Controllers\RepliesTVController;
use App\Http\Controllers\ServiceProviderController;
use App\Http\Controllers\SocialLoginController;
use App\Http\Controllers\StreamController;
use App\Http\Controllers\StreamControllers;
use App\Http\Controllers\SubcategoryAppController;
use App\Http\Controllers\SubscriptionController;
use App\Http\Controllers\TranscodeController;
use App\Http\Controllers\TvStreamProgramsController;
use App\Http\Controllers\UserController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Session helpers
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->get('user', [\App\Http\Controllers\SessionController::class, 'user']);

Route::post('validate-token', [\App\Http\Controllers\SessionController::class, 'validateToken']);

/*
|--------------------------------------------------------------------------
| Authenticated routes (Sanctum token required)
|--------------------------------------------------------------------------
*/

Route::middleware('auth:sanctum')->group(function () {

    // User
    Route::post('logout', [UserController::class, 'logoutAPI']);
    Route::post('heartbeat', [UserController::class, 'heartbeatAPI'])->middleware('throttle:10,1');
    Route::post('update-user-firebase-token', [UserController::class, 'updateFirebaseTokenAPI']);
    Route::get('get-user-profile', [UserController::class, 'userProfileAPI']);
    Route::get('get-user-profile2', [UserController::class, 'userProfileAPI2']);
    Route::post('update-profile', [UserController::class, 'updateUserProfileAPI']);
    Route::patch('profile/country', [UserController::class, 'updateCountryAPI']);
    Route::post('edit/profile', [UserController::class, 'updateUserProfileAPI']); // legacy alias of update-profile
    Route::post('change-password', [UserController::class, 'changePasswordAPI']);
    Route::post('account/delete', [DeleteAccountController::class, 'deleteAccount']);

    // Streaming
    Route::post('get-stream-links', [LiveStreamController::class, 'streamLinkByNetworkAPI']);
    Route::get('streams', [StreamControllers::class, 'retrieveStreams']);
    Route::post('store-stream', [StreamControllers::class, 'store']);
    Route::post('streams/{streamId}/view', [StreamControllers::class, 'storeView']);
    Route::get('podcasts', [StreamControllers::class, 'podcast'])->name('podcasts.index');

    // Subscriptions & payments
    Route::post('payment/service/provider/list', [PaymentController::class, 'serviceProvidersAPI']);
    Route::post('payment/service/push', [SubscriptionController::class, 'pushPaymentAPI']); // legacy alias of subscribe
    Route::post('payment/user/transactions', [PaymentController::class, 'userTransactionsAPI']);
    Route::get('check-user-subscription-status', [PaymentController::class, 'checkUserSubscriptionStatusAPI']);
    Route::post('broadcast/channels/list', [ServiceProviderController::class, 'index']);
    Route::post('subscribe', [SubscriptionController::class, 'pushPaymentAPI']);

    // App content: categories, programs, articles, adverts
    Route::get('categories-app', [SubcategoryAppController::class, 'index']);
    Route::get('categories-app/{categoryId}/subcategories', [SubcategoryAppController::class, 'index2']);
    Route::get('subcategories-app/{subcategoryId}/programs', [ProgramAppController::class, 'index']);
    Route::get('programs-data', [ProgramAppController::class, 'getProgramData']);
    Route::get('get-programs-data', [ProgramAppController::class, 'getSubcategories']);
    Route::get('programs-info', [SubcategoryAppController::class, 'index']); // categories with their subcategories
    Route::post('store-program', [ProgramController::class, 'store'])->name('store-program');
    Route::get('article', [ArticleController::class, 'index']);
    Route::get('article/{id}', [ArticleController::class, 'show']);
    Route::get('radio-adverts', [RadioAdController::class, 'index']);
    Route::get('promo-adverts', [AdvertController::class, 'index']);

    // Program comments, replies & reactions
    Route::post('comments', [CommentController::class, 'store']);
    Route::delete('comments/{commentId}', [CommentController::class, 'destroy']);
    Route::post('fetch-comments', [CommentController::class, 'fetchComments']); // deprecated: use GET programs/{programId}/comments
    Route::get('programs/{programId}/comments', [ProgramCommentsController::class, 'index']);
    Route::get('comments/{commentId}/replies', [ProgramCommentsController::class, 'replies']);
    Route::post('reply', [CommentController::class, 'reply']);
    Route::get('replies/{programId}', [RepliesController::class, 'index']);
    Route::post('reaction', [CommentController::class, 'reaction']);
    Route::delete('comments/{commentId}/reaction', [CommentController::class, 'removeReaction']);
    Route::get('reaction/status/{commentId}', [CommentController::class, 'getUserReactionStatus']);
    Route::get('comments/{commentId}/reactions/count', [CommentController::class, 'getReactionCount']);
    Route::get('comments/{commentId}/reactions', [CommentController::class, 'getReactions']);

    // TV comments
    Route::post('tv_reaction', [CommentTVController::class, 'reaction']);
    Route::get('tv_replies/{programId}', [RepliesTVController::class, 'index']);

    // News, news comments & reactions
    Route::get('news', [NewsController::class, 'getNewsApi']);
    Route::get('news/{newsId}', [CommentNewsController::class, 'getNewsReactions']);
    Route::post('news_comments', [CommentNewsController::class, 'store']);
    Route::post('news_reaction', [CommentNewsController::class, 'reaction']);
    Route::get('news_replies/{newsId}', [RepliesNewsController::class, 'index']);
    Route::post('get-news-comments', [NewsController::class, 'getNewsComments']);
    Route::post('news-reactions', [NewsController::class, 'getReactions']);
    Route::post('comment_reaction', [NewsController::class, 'reaction']);
    Route::get('new-comments/{commentId}/reactions', [NewsController::class, 'getReactionDetails']);
});

/*
|--------------------------------------------------------------------------
| Public routes
|--------------------------------------------------------------------------
*/

// Authentication & OTP
Route::post('login', [UserController::class, 'loginAPI']);
Route::post('register', [UserController::class, 'registerAPI']);
Route::post('new-auth-otp', [UserController::class, 'resendOneTimePassword']);
Route::post('otp-verification', [UserController::class, 'verifyOneTimePasswordAPI']);
Route::post('otp-verification1', [UserController::class, 'verifyOneTimePasswordAPI1'])->middleware('throttle:10,1');
Route::post('reset-password', [UserController::class, 'resetPasswordAPI'])->middleware('throttle:10,1');
Route::post('social-login', [SocialLoginController::class, 'login'])->middleware('throttle:10,1');

// General app info
Route::post('register-app-installation', [GeneralController::class, 'registerAppInstallationAPI'])->middleware('throttle:app-installations');
Route::get('about', [GeneralController::class, 'aboutDataAPI']);
Route::get('available-countries', [GeneralController::class, 'activeCountries']);
Route::post('app-message', [PushMessageController::class, 'appMessage']);

// Streaming server hooks (called by the media server)
Route::any('publish/auth/{key?}', [LiveStreamController::class, 'publishAuth']);
Route::post('stream/live/tv', [LiveStreamController::class, 'liveTV']);
Route::post('live/start', [LiveStreamController::class, 'start']);
Route::post('live/end', [LiveStreamController::class, 'end']);
Route::post('stream/test', [LiveStreamController::class, 'test']);

// Live TV & radio
Route::get('radio-stream', [RadioController::class, 'stream']);
Route::get('live-stream', [StreamController::class, 'stream']);
Route::get('livetv/stream-url', [LiveTVController::class, 'getStreamUrl']);
Route::get('latest-program', [RadioProgramStreamController::class, 'latestProgram']);
Route::post('update-program', [TvStreamProgramsController::class, 'storeLiveProgram']);

// TV comments (CommentTVController enforces auth:sanctum in its constructor)
Route::post('tv_comments', [CommentTVController::class, 'store']);

// Transcoding spawns ffmpeg: authenticated users only, max 3 requests per minute
Route::post('transcode', [TranscodeController::class, 'transcode'])
    ->middleware(['auth:sanctum', 'throttle:3,1']);

// Payment provider callbacks
Route::post('payment/service/{provider}/callback/{merchant}', [SubscriptionController::class, 'paymentCallbackAPI']);
