<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Route;



Route::redirect("/", 'dashboard');




      //// BY AUSTIN
              //delete account
Route::get('/delete-account', [\App\Http\Controllers\DeleteAccountController::class, 'delete'])->name('delete-account');
Route::post('/get-email', [\App\Http\Controllers\DeleteAccountController::class, 'get_email'])->name('get-email');
Route::get('/confirm-account-deletion/{token}', [\App\Http\Controllers\DeleteAccountController::class, 'showConfirmAccountDeletion'])->name('confirm-account-deletion-show');
Route::post('/confirm-account-deletion/{token}', [\App\Http\Controllers\DeleteAccountController::class, 'confirmAccountDeletion'])->name('confirm-account-deletion');
Route::get('/privacy', [\App\Http\Controllers\PublicPageController::class, 'privacy']);

// Mobile API documentation (Swagger UI). Staff only unless API_DOCS_PUBLIC=true; see ApiDocsController.
Route::get('/api-docs', [\App\Http\Controllers\ApiDocsController::class, 'index'])->name('api-docs');
Route::get('/api-docs/openapi.yaml', [\App\Http\Controllers\ApiDocsController::class, 'spec'])->name('api-docs.spec');


/*
|--------------------------------------------------------------------------
| Portal (staff only)
|--------------------------------------------------------------------------
| Signed-in accounts without a portal role are signed out ("staff" middleware).
| Each area is limited to the roles that see it in the side menu; deletes use
| HTTP DELETE (with CSRF protection) instead of GET links.
*/
Route::middleware(['auth:sanctum', config('jetstream.auth_session'), 'staff'])->group(function () {

    Route::get('signout', [\App\Http\Controllers\SessionController::class, 'signout']);

    // ---- Every staff member -------------------------------------------------
    Route::get('/dashboard', [\App\Http\Controllers\DashboardController::class, 'index'])->name('dashboard');
    Route::get('/dashboard/live-tv-radio-streams', [\App\Http\Controllers\DashboardController::class, 'liveTvRadioStreams'])->name('live-tv-radio-streams');
    Route::get('/dashboard/online-users', [\App\Http\Controllers\DashboardController::class, 'onlineUsers'])->name('dashboard.online-users');

    // Live feed monitoring
    Route::get('/dashboard/live/feed/monitoring/{station?}', [\App\Http\Controllers\LiveStreamController::class, 'feedMonitoringPage'])->name('live_feed_monitor');
    Route::post('/dashboard/live/feed/update/channel/mode', [\App\Http\Controllers\LiveStreamController::class, 'updateChannelModeSettings'])->name('live_feed_update_channel_mode');
    Route::post('/dashboard/live/feed/update/channel/urls', [\App\Http\Controllers\LiveStreamController::class, 'updateChannelUrls'])->name('live_feed_update_channel_urls');
    Route::get('/latest-program', [\App\Http\Controllers\RadioProgramStreamController::class, 'latestProgram']);
    Route::get('/programs/latest', [\App\Http\Controllers\TvStreamProgramsController::class, "getCurrentProgram"]);

    // Comments
    Route::get('/comments', [\App\Http\Controllers\CommentController::class, 'index'])->name('comments.index');
    Route::get('/comments/{programId}', [\App\Http\Controllers\CommentController::class, 'getComments'])->name('comments.show');
    Route::get('/programs/comments/{programId}', [\App\Http\Controllers\CommentController::class, 'showComments'])->name('programs.comments');
    Route::get('/export-programs', [\App\Http\Controllers\CommentController::class, 'exportToExcel'])->name('export.programs');

    // ---- Approvals (approvers; the controller also checks the department) ----
    Route::middleware('role:Super Admin|News Editor|Programmes Approver|Commercial Approver')->group(function () {
        Route::get('/approvals', [\App\Http\Controllers\ApprovalController::class, 'index'])->name('approvals.index');
        Route::post('/approvals/{approvalRequest}/approve', [\App\Http\Controllers\ApprovalController::class, 'approve'])->name('approvals.approve');
        Route::post('/approvals/{approvalRequest}/reject', [\App\Http\Controllers\ApprovalController::class, 'reject'])->name('approvals.reject');
    });

    // ---- Commercial -----------------------------------------------------------
    Route::middleware('role:Super Admin|Commercial Department|Commercial Approver')->group(function () {
        Route::get('subscribers', [\App\Http\Controllers\SubscriptionController::class, 'index'])->name('subscribers');
        Route::get('sales', [\App\Http\Controllers\PaymentController::class, 'index'])->name('sales');
        Route::get('/transactions', [\App\Http\Controllers\TransactionController::class, 'index'])->name('transactions.index');

        // video adverts
        Route::get('advertisements', [\App\Http\Controllers\AdvertisementController::class, 'index'])->name('advertisements');
        Route::post('/store-advert', [\App\Http\Controllers\AdvertisementController::class, 'store'])->name('store-advert');
        Route::get('/upload-advert', [\App\Http\Controllers\AdvertisementController::class, 'create'])->name('upload-advert');
        Route::post('/search-advert', [\App\Http\Controllers\AdvertisementController::class, 'search'])->name('search-advert');
        Route::delete('advertisements/{id}/delete', [\App\Http\Controllers\AdvertisementController::class, 'delete'])->name('delete-advert');
        Route::get('advertisements/{id}/edit', [\App\Http\Controllers\AdvertisementController::class, 'edit'])->name('edit-advert');
        Route::put('advertisements/{id}/update', [\App\Http\Controllers\AdvertisementController::class, 'update'])->name('update-advert');

        // promo adverts
        Route::get('promo-adverts', [\App\Http\Controllers\PromoAdvertsController::class, 'index'])->name('promo-adverts');
        Route::post('/store-promo-advert', [\App\Http\Controllers\PromoAdvertsController::class, 'store'])->name('store-promo-advert');
        Route::get('/upload-promo-advert', [\App\Http\Controllers\PromoAdvertsController::class, 'create'])->name('upload-promo-advert');
        Route::post('/search-promo-advert', [\App\Http\Controllers\PromoAdvertsController::class, 'search'])->name('search-promo-advert');
        Route::delete('promo-adverts/{id}/delete', [\App\Http\Controllers\PromoAdvertsController::class, 'delete'])->name('delete-promo-advert');
        Route::get('promo-adverts/{id}/edit', [\App\Http\Controllers\PromoAdvertsController::class, 'edit'])->name('edit-promo-advert');
        Route::put('promo-adverts/{id}/update', [\App\Http\Controllers\PromoAdvertsController::class, 'update'])->name('update-promo-advert');

        // radio adverts
        Route::get('radio-adverts', [\App\Http\Controllers\RadioAdvertsController::class, 'index'])->name('radio-adverts');
        Route::post('/store-radio-advert', [\App\Http\Controllers\RadioAdvertsController::class, 'store'])->name('store-radio-advert');
        Route::get('/upload-radio-advert', [\App\Http\Controllers\RadioAdvertsController::class, 'create'])->name('upload-radio-advert');
        Route::post('/search-radio-advert', [\App\Http\Controllers\RadioAdvertsController::class, 'search'])->name('search-radio-advert');
        Route::delete('radio-adverts/{id}/delete', [\App\Http\Controllers\RadioAdvertsController::class, 'delete'])->name('delete-radio-advert');
        Route::get('radio-adverts/{id}/edit', [\App\Http\Controllers\RadioAdvertsController::class, 'edit'])->name('edit-radio-advert');
        Route::put('radio-adverts/{id}/update', [\App\Http\Controllers\RadioAdvertsController::class, 'update'])->name('update-radio-advert');
    });

    // ---- News (news, categories, subcategories, seasons) ---------------------
    Route::middleware('role:Super Admin|Newsroom|News Editor')->group(function () {
        Route::get('news', [\App\Http\Controllers\NewsController::class, 'index'])->name('news');
        Route::get('/upload-news', [\App\Http\Controllers\NewsController::class, 'create'])->name('upload-news');
        Route::post('/search-news', [\App\Http\Controllers\NewsController::class, 'search'])->name('search-news');
        Route::post('/store-news', [\App\Http\Controllers\NewsController::class, 'store'])->name('store-news');
        Route::delete('/news/{id}/delete', [\App\Http\Controllers\NewsController::class, 'delete'])->name('delete-news');
        Route::get('news/{id}/edit', [\App\Http\Controllers\NewsController::class, 'edit'])->name('edit-news');
        Route::get('news/{id}/read', [\App\Http\Controllers\NewsController::class, 'read'])->name('read-news');
        Route::get('news/{id}/load-comments', [\App\Http\Controllers\NewsController::class, 'loadComments'])->name('load-comments');
        Route::put('news/{id}/update', [\App\Http\Controllers\NewsController::class, 'update'])->name('update-news');

        // categories
        Route::get('categories', [\App\Http\Controllers\CategoryController::class, 'index'])->name('categories');
        Route::get('/upload-category', [\App\Http\Controllers\CategoryController::class, 'create'])->name('upload-category');
        Route::post('/search-category', [\App\Http\Controllers\CategoryController::class, 'search'])->name('search-category');
        Route::post('/store-category', [\App\Http\Controllers\CategoryController::class, 'store'])->name('store-category');
        Route::delete('/categories/{id}/delete', [\App\Http\Controllers\CategoryController::class, 'delete'])->name('delete-category');
        Route::delete('/categories/{id}', [\App\Http\Controllers\CategoryController::class, 'destroy'])->name('categories.destroy');
        Route::get('categories/{id}/edit', [\App\Http\Controllers\CategoryController::class, 'edit'])->name('edit-category');
        Route::get('categories/{id}', [\App\Http\Controllers\CategoryController::class, 'show'])->name('show-category');
        Route::put('categories/{id}/update', [\App\Http\Controllers\CategoryController::class, 'update'])->name('update-category');

        // sub categories
        Route::get('sub-categories/{id}/upload', [\App\Http\Controllers\SubCategoryController::class, 'create'])->name('upload-subCategory');
        Route::post('/store-SubCategory', [\App\Http\Controllers\SubCategoryController::class, 'store'])->name('store-subCategory');
        Route::delete('/sub-categories/{id}/delete', [\App\Http\Controllers\SubCategoryController::class, 'delete'])->name('delete-subCategory');
        Route::get('sub-categories/{id}/edit', [\App\Http\Controllers\SubCategoryController::class, 'edit'])->name('edit-subCategory');
        Route::put('sub-categories/{id}/update', [\App\Http\Controllers\SubCategoryController::class, 'update'])->name('update-subCategory');
        Route::get('sub-categories/{id}/get', [\App\Http\Controllers\SubCategoryController::class, 'get'])->name('get-subcategories');

        // seasons
        Route::post('/store-season', [\App\Http\Controllers\SeasonController::class, 'store'])->name('store-season');
        Route::put('seasons/{id}/update', [\App\Http\Controllers\SeasonController::class, 'update'])->name('update-season');
        Route::delete('/seasons/{id}/delete', [\App\Http\Controllers\SeasonController::class, 'delete'])->name('delete-season');
        Route::get('seasons/{id}/edit', [\App\Http\Controllers\SeasonController::class, 'edit'])->name('edit-season');
        Route::get('seasons/{id}/get', [\App\Http\Controllers\SeasonController::class, 'get'])->name('get-seasons');
    });

    // ---- Category pickers used by both News and TV program forms -------------
    Route::middleware('role:Super Admin|Newsroom|News Editor|Production|Programmes Approver')->group(function () {
        Route::get('/subcategories/{categoryId}', [\App\Http\Controllers\ProgramController::class, 'getSubcategories'])->name('getSubcategories');
        Route::get('/seasons/{subcategoryId}', [\App\Http\Controllers\ProgramController::class, 'getSeasons'])->name('getSeasons');
    });

    // ---- Programmes (TV programs) --------------------------------------------
    Route::middleware('role:Super Admin|Production|Programmes Approver')->group(function () {
        Route::get('programs', [\App\Http\Controllers\ProgramController::class, 'index'])->name('programs');
        Route::get('/upload-program', [\App\Http\Controllers\ProgramController::class, 'create'])->name('upload-program');
        Route::post('/search-program', [\App\Http\Controllers\ProgramController::class, 'search'])->name('search-program');
        Route::post('/store-program', [\App\Http\Controllers\ProgramController::class, 'store'])->name('store-program.web');
        Route::delete('/programs/{id}/delete', [\App\Http\Controllers\ProgramController::class, 'delete'])->name('delete-program');
        Route::get('programs/{id}/edit', [\App\Http\Controllers\ProgramController::class, 'edit'])->name('edit-program');
        Route::put('programs/{id}/update', [\App\Http\Controllers\ProgramController::class, 'update'])->name('update-program');
    });

    // ---- Super Admin only ------------------------------------------------------
    Route::middleware('role:Super Admin')->group(function () {
        // users and staff accounts
        Route::get('user/index', [\App\Http\Controllers\UserController::class, 'index'])->name('user_index');
        Route::get('/super-user', [\App\Http\Controllers\AdminController::class, 'display'])->name('super-user');
        Route::post('/super-user/create', [\App\Http\Controllers\AdminController::class, 'AddAdmin'])->name('super-user.create');
        Route::post('/super-user/grant', [\App\Http\Controllers\AdminController::class, 'grantRole'])->name('super-user.grant');
        Route::get('/activity-log', [\App\Http\Controllers\ActivityLogController::class, 'index'])->name('activity-log');

        // reports
        Route::get('reports', [\App\Http\Controllers\ReportsController::class, 'index'])->name('reports');
        Route::get('/generate-users-report', [\App\Http\Controllers\ReportsController::class, 'generateUsersReport'])->name('generate-users-report');
        Route::post('/generate-subscribers-report', [\App\Http\Controllers\ReportsController::class, 'generateSubscribersReport'])->name('generate-subscribers-report');
        Route::post('/generate-transactions-report', [\App\Http\Controllers\ReportsController::class, 'generateTransactionsReport'])->name('generate-transactions-report');
        Route::post('/generate-streams-report', [\App\Http\Controllers\ReportsController::class, 'generateStreamsReport'])->name('generate-streams-report');
        Route::post('/generate-news-report', [\App\Http\Controllers\newsReportController::class, 'generateNewsReport'])->name('generate-news-report');
        Route::post('/generate-vod-report', [\App\Http\Controllers\vodReport::class, 'generateVodReport'])->name('generate-vod-report');
        Route::post('/generate-times-report', [\App\Http\Controllers\TimesReport::class, 'generateTimesReport'])->name('generate-times-report');
        Route::post('/generate-mostViewedPrograms-report', [\App\Http\Controllers\MostViewedProgramsReportController::class, 'generateReport'])->name('generate-mostViewedPrograms-report');
        Route::post('/generate-mostWatchedVodPrograms-report', [\App\Http\Controllers\MostWatchedVodProgramsReportController::class, 'generateReport'])->name('generate-mostWatchedVodPrograms-report');

        // push messages
        Route::get('push-messages', [\App\Http\Controllers\PushMessageController::class, 'index'])->name('push-messages');
        Route::post('/store-push-message', [\App\Http\Controllers\PushMessageController::class, 'store'])->name('store-push-message');
        Route::get('/add-push-message', [\App\Http\Controllers\PushMessageController::class, 'create'])->name('add-push-message');
        Route::post('/search-push-message', [\App\Http\Controllers\PushMessageController::class, 'search'])->name('search-push-message');
        Route::delete('push-messages/{id}/delete', [\App\Http\Controllers\PushMessageController::class, 'delete'])->name('delete-push-message');
        Route::get('push-messages/{id}/edit', [\App\Http\Controllers\PushMessageController::class, 'edit'])->name('edit-push-message');
        Route::put('push-messages/{id}/update', [\App\Http\Controllers\PushMessageController::class, 'update'])->name('update-push-message');

        // voting and poll options (not in the menu)
        Route::get('voting', [\App\Http\Controllers\VotingController::class, 'index'])->name('voting');
        Route::get('/create-voting-link', [\App\Http\Controllers\VotingController::class, 'create'])->name('create-voting-link');
        Route::post('/store-voting-link', [\App\Http\Controllers\VotingController::class, 'store'])->name('store-voting-link');
        Route::post('/search-poll', [\App\Http\Controllers\VotingController::class, 'search'])->name('search-poll');
        Route::get('voting/{id}/edit', [\App\Http\Controllers\VotingController::class, 'edit'])->name('edit-voting-link');
        Route::get('voting/{id}', [\App\Http\Controllers\VotingController::class, 'show'])->name('show-poll');
        Route::put('voting/{id}/update', [\App\Http\Controllers\VotingController::class, 'update'])->name('update-voting-link');
        Route::delete('voting/{id}/delete', [\App\Http\Controllers\VotingController::class, 'delete'])->name('delete-voting-link');
        Route::get('poll-options/{id}/upload', [\App\Http\Controllers\PollOPtionsController::class, 'create'])->name('create-poll-option');
        Route::post('/store-option', [\App\Http\Controllers\PollOPtionsController::class, 'store'])->name('store-option');
        Route::delete('/poll-options/{id}/delete', [\App\Http\Controllers\PollOPtionsController::class, 'delete'])->name('delete-option');
        Route::get('poll-options/{id}/edit', [\App\Http\Controllers\PollOPtionsController::class, 'edit'])->name('edit-option');
        Route::put('poll-options/{id}/update', [\App\Http\Controllers\PollOPtionsController::class, 'update'])->name('update-option');
        Route::get('poll-options/{id}/get', [\App\Http\Controllers\PollOPtionsController::class, 'get'])->name('get-options');

        // live TV / radio schedules and stream settings (not in the menu)
        Route::get('tvStreamPrograms', [\App\Http\Controllers\TvStreamProgramsController::class, 'index'])->name('tvStreamPrograms');
        Route::get('tvStreamPrograms/{id}/edit', [\App\Http\Controllers\TvStreamProgramsController::class, 'edit'])->name('edit-tv-stream-program');
        Route::put('tvStreamPrograms/{id}/update', [\App\Http\Controllers\TvStreamProgramsController::class, 'update'])->name('update-tv-stream-program');
        Route::delete('tvStreamPrograms/{id}/delete', [\App\Http\Controllers\TvStreamProgramsController::class, 'delete'])->name('delete-tv-stream-program');
        Route::get('/import-tv-stream-programs', [\App\Http\Controllers\TvStreamProgramsController::class, 'create'])->name('import-tv-stream-programs');
        Route::post('/store-tv-stream-programs', [\App\Http\Controllers\TvStreamProgramsController::class, 'storeTvStreamPrograms'])->name('store-tv-stream-programs');
        Route::get('radioStreamPrograms', [\App\Http\Controllers\RadioStreamProgramsController::class, 'index'])->name('radioStreamPrograms');
        Route::get('radioStreamPrograms/{id}/edit', [\App\Http\Controllers\RadioStreamProgramsController::class, 'edit'])->name('edit-radio-stream-program');
        Route::put('radioStreamPrograms/{id}/update', [\App\Http\Controllers\RadioStreamProgramsController::class, 'update'])->name('update-radio-stream-program');
        Route::delete('radioStreamPrograms/{id}/delete', [\App\Http\Controllers\RadioStreamProgramsController::class, 'delete'])->name('delete-radio-stream-program');
        Route::get('/import-radio-stream-programs', [\App\Http\Controllers\RadioStreamProgramsController::class, 'create'])->name('import-radio-stream-programs');
        Route::post('/store-radio-stream-programs', [\App\Http\Controllers\RadioStreamProgramsController::class, 'storeRadioStreamPrograms'])->name('store-radio-stream-programs');
        Route::post('/store-podcast-url', [\App\Http\Controllers\StreamControllers::class, 'storePodcastUrls'])->name('post-podcast-url');
        Route::post('/store-stream', [\App\Http\Controllers\StreamControllers::class, 'storeUrls'])->name('post-url');
        Route::get('/podcasts', [\App\Http\Controllers\StreamControllers::class, 'podcast1'])->name('podcasts.web.index');
    });
});

Route::get("stream", [\App\Http\Controllers\LiveStreamController::class, "stream"])->name('stream');
Route::get("uploads/{id}", [\App\Http\Controllers\VideoController::class, 'stream'])->name('videos.stream');

Route::get("display-stream", [\App\Http\Controllers\StreamControllers::class, 'display'])->name('display');




