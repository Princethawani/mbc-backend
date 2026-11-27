<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

use App\Http\Controllers\AuthController;
use App\Http\Controllers\ArticleController;
use App\Http\Controllers\CommentController;
use App\Http\Controllers\AdvertController;
use App\Http\Controllers\LiveTVController;
use App\Http\Controllers\ProgramAppController;
use App\Helpers\Helper;
use App\Models\News;
use App\Http\Controllers\DeleteAccountController;

Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
    return $request->user();

});






Route::post('/validate-token', function (Request $request) {
    $user = Auth::guard('sanctum')->user();

    if ($user) {
        return response()->json([
            'id' =>$user->id,
            'name' =>$user->name,
            'email' =>$user->email,
            'profile_photo_path' =>$user->profile_photo_path?? asset('default-user.png'),

        ]);
    }
    return response()->json(['message' => 'Unauthorized'], 401);
});







Route::group(['middleware' => ['auth:sanctum']], function() {

    //// BY JONES
    # User Module
    Route::post("logout", [\App\Http\Controllers\UserController::class, "logoutAPI"]);
    Route::post('update-user-firebase-token', [\App\Http\Controllers\UserController::class, "updateFirebaseTokenAPI"]);
    Route::get('get-user-profile', [\App\Http\Controllers\UserController::class, "userProfileAPI"]);

    Route::get('get-user-profile2', [\App\Http\Controllers\UserController::class, "userProfileAPI2"]);

    Route::post('update-profile', [\App\Http\Controllers\UserController::class, "updateUserProfileAPI"]);
    Route::post('change-password', [\App\Http\Controllers\UserController::class, "changePasswordAPI"]);
    # Streaming Module
    Route::post('get-stream-links', [\App\Http\Controllers\LiveStreamController::class, "streamLinkByNetworkAPI"]);

    # Subscription Module
    Route::post('payment/service/provider/list', [\App\Http\Controllers\PaymentController::class, "serviceProvidersAPI"]);
    Route::post('payment/service/push', [\App\Http\Controllers\PaymentController::class, "pushAPI"]);
    Route::post('payment/user/transactions', [\App\Http\Controllers\PaymentController::class, "userTransactionsAPI"]);
    Route::get('check-user-subscription-status', [\App\Http\Controllers\PaymentController::class, "checkUserSubscriptionStatusAPI"]);
    Route::post('broadcast/channels/list', [\App\Http\Controllers\ServiceProviderController::class, "index"]);
    Route::post('subscribe', [\App\Http\Controllers\SubscriptionController::class, 'pushPaymentAPI']);

    ////By SUNGA
    #App-Content


    Route::get('replies/{programId}', [\App\Http\Controllers\RepliesController::class, 'index']);
    //
//    Route::post('tv_response', [\App\Http\Controllers\CommentTVController::class, 'reply']);
    Route::post('tv_reaction', [\App\Http\Controllers\CommentTVController::class, 'reaction']);
    Route::get('tv_replies/{programId}', [\App\Http\Controllers\RepliesTVController::class, 'index']);

    //    Route::post('news_response', [\App\Http\Controllers\CommentNewsController::class, 'reply']);

    Route::post('news_comments', [\App\Http\Controllers\CommentNewsController::class, 'store']);

    //KEEP

    Route::post('news_reaction', [\App\Http\Controllers\CommentNewsController::class, 'reaction']);

    Route::get('news_replies/{newsId}', [\App\Http\Controllers\RepliesNewsController::class, 'index']);
    //
    Route::get('news', [\App\Http\Controllers\NewsController::class, 'getNewsApi']);
    Route::post('get-news-comments', [\App\Http\Controllers\NewsController::class, 'getNewsComments']);

    Route::post('news-reactions', [\App\Http\Controllers\NewsController::class, 'getReactions']);
    
    Route::post('comment_reaction', [\App\Http\Controllers\NewsController::class, 'reaction']);

    Route::get('news/{newsId}', [\App\Http\Controllers\CommentNewsController::class, 'getNewsReactions']);



    //route to work with

    Route::get('/subcategories-app/{subcategoryId}/programs', [\App\Http\Controllers\ProgramAppController::class, 'index']);
    Route::get('/categories-app', [\App\Http\Controllers\CategoryAppController::class, 'index']);
    Route::get('/categories-app/{categoryId}/subcategories', [\App\Http\Controllers\SubcategoryAppController::class, 'index']);

    Route::get('/categories-app', [\App\Http\Controllers\SubcategoryAppController::class, 'index']);


    
    //
    Route::get('article', [\App\Http\Controllers\ArticleController::class, 'index']);
    Route::get('article/{id}', [\App\Http\Controllers\ArticleController::class, 'show']);
    Route::get('programs-data', [\App\Http\Controllers\ProgramAppController::class, 'getProgramData']);
    Route::get('get-programs-data', [\App\Http\Controllers\ProgramAppController::class, 'getSubcategories']);
    Route::get('programs-info', [\App\Http\Controllers\ProgramAppController::class, 'getCategoriesWithSubcategories']);
    #etSubcategories
    //

    Route::get('radio-adverts', [\App\Http\Controllers\RadioAdController::class, 'index']);


    //// BY AUSTIN
          /// payments
//    Route::post('subscribe', [\App\Http\Controllers\PaymentsController::class, 'processPayment']);



/**
 * Comments Section
 * By Wongani, Prince
 */

   Route::post('comments', [\App\Http\Controllers\CommentController::class, 'store']);

   Route::delete('comments/{commentId}', [\App\Http\Controllers\CommentController::class, 'destroy']);
   
    Route::post('/fetch-comments', [\App\Http\Controllers\CommentController::class, 'fetchComments']);
    Route::post('streams/{streamId}/view', [\App\Http\Controllers\StreamControllers::class, 'storeView']);

    Route::get('/podcasts', [\App\Http\Controllers\StreamControllers::class, 'podcast'])->name('podcasts.index');


    Route::get('/streams', [\App\Http\Controllers\StreamControllers::class, 'retrieveStreams']);

    /// Wongani Msumba 22 October, 2024
    Route::post('/store-stream', [\App\Http\Controllers\StreamControllers::class, 'store']);

    Route::post('/account/delete', [DeleteAccountController::class, 'deleteAccount']);

//comments
   

    //reply
    Route::post('reply', [\App\Http\Controllers\CommentController::class, 'reply']);

//reaction
    Route::post('reaction', [\App\Http\Controllers\CommentController::class, 'reaction']);

//user reaction
    Route::get('reaction/status/{commentId}', [\App\Http\Controllers\CommentController::class, 'getUserReactionStatus']);

//get reaction count
    Route::get('comments/{commentId}/reactions/count', [\App\Http\Controllers\CommentController::class, 'getReactionCount']);

//get reactions
    Route::get('comments/{commentId}/reactions', [\App\Http\Controllers\CommentController::class, 'getReactions']);

//edit profile
    Route::post('edit/profile', [\App\Http\Controllers\UserController::class, 'editProfile']);


    Route::get('new-comments/{commentId}/reactions', [\App\Http\Controllers\NewsController::class, 'getReactionDetails']);

    Route::post('/store-program', [\App\Http\Controllers\ProgramController::class, 'store'])->name('store-program');


    Route::get('promo-adverts', [\App\Http\Controllers\AdvertController::class, 'index']);

});

//// BY JONES
Route::any('publish/auth/{key?}', [\App\Http\Controllers\LiveStreamController::class, "publishAuth"]);
Route::post('stream/live/tv', [\App\Http\Controllers\LiveStreamController::class, "liveTV"]);
Route::post('live/start', [\App\Http\Controllers\LiveStreamController::class, "start"]);
Route::post('live/end', [\App\Http\Controllers\LiveStreamController::class, "end"]);

Route::post('stream/test', [\App\Http\Controllers\LiveStreamController::class, "test"]);

Route::post('register-app-installation', [\App\Http\Controllers\GeneralController::class, 'registerAppInstallationAPI']);

Route::get('about', [\App\Http\Controllers\GeneralController::class, 'aboutDataAPI']);

Route::get('available-countries', [\App\Http\Controllers\GeneralController::class, 'activeCountries']);

Route::post('login', [\App\Http\Controllers\UserController::class, 'loginAPI']);

Route::post('register', [\App\Http\Controllers\UserController::class, 'registerAPI']);

Route::post('new-auth-otp', [\App\Http\Controllers\UserController::class, "resendOneTimePassword"]);

Route::post('otp-verification', [\App\Http\Controllers\UserController::class, "verifyOneTimePasswordAPI"]);

Route::post('otp-verification1', [\App\Http\Controllers\UserController::class, "verifyOneTimePasswordAPI1"]);

Route::post('reset-password', [\App\Http\Controllers\UserController::class, "resetPasswordAPI"]);

Route::post('user-subscription-payment-callback', [\App\Http\Controllers\PaymentController::class, "userSubscriptionCallback"]);
Route::post('payment/service/{provider}/callback/{merchant}', [\App\Http\Controllers\SubscriptionController::class, "paymentCallbackAPI"]);

//BY AUSTIN
//(app version)
Route::post('app-message', [\App\Http\Controllers\PushMessageController::class, 'appMessage']);
Route::post('update-program', [\App\Http\Controllers\TvStreamProgramsController::class, 'storeLiveProgram']);
Route::post('/transcode', [\App\Http\Controllers\TranscodeController::class, 'transcode']);

// payments
Route::post('/airtel-money/pay', [\App\Http\Controllers\AirtelMoneyController::class, 'pay']);
Route::post('/payment/callback', [\App\Http\Controllers\PaymentCallbackController::class, 'callback']);



//BY SUNGA
Route::get('radio-stream', [\App\Http\Controllers\RadioController::class, 'stream']);

Route::get('/live-stream', [\App\Http\Controllers\StreamController::class, 'stream']);

Route::get('/livetv/stream-url', [LiveTVController::class, 'getStreamUrl']);

Route::get('/latest-program', [\App\Http\Controllers\RadioProgramStreamController::class, 'latestProgram']);

////
Route::post('tv_comments', [\App\Http\Controllers\CommentTVController::class, 'store']);


/////
///






