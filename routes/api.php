<?php

use App\Http\Controllers\Api\AppleWalletDeviceController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BonusPenaltyController;
use App\Http\Controllers\Api\CompetitionController;
use App\Http\Controllers\Api\FcmTokenController;
use App\Http\Controllers\Api\InfoVideoController;
use App\Http\Controllers\Api\NotificationController;
use App\Http\Controllers\Api\OrderController;
use App\Http\Controllers\Api\PointTransferController;
use App\Http\Controllers\Api\QuizController;
use App\Http\Controllers\Api\QuizQuestionController;
use App\Http\Controllers\Api\RewardController;
use App\Http\Controllers\Api\SettingController;
use App\Http\Controllers\Api\SocialMediaController;
use App\Http\Controllers\Api\SsoAuthController;
use App\Http\Controllers\Api\UserAnswerController;
use App\Http\Controllers\Api\UserController;
use App\Http\Controllers\Api\WalletController;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| API Routes
|--------------------------------------------------------------------------
|
| Here is where you can register API routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "api" middleware group. Make something great!
|
*/

Route::middleware('swagger.auth')->get('/swagger', function () {
    // Define which documentation to use, defaulting to 'default' if not set
    $documentation = config('l5-swagger.documentation') ?? 'default';
    $useAbsolutePath = true;

    return view('vendor.l5-swagger.index', compact('documentation', 'useAbsolutePath'));
});

/*
 * The routes the mobile app calls, served at /api and again at /api/v1.
 * Installed apps still call /api, so it has to keep answering as v1 does. For a
 * breaking change, add the new endpoint under a v2 prefix and leave these alone.
 */
$appRoutes = function () {
    Route::middleware('auth:sanctum')->get('/user', function (Request $request) {
        return $request->user();
    });

    // Route::group(['middleware' => 'setlocale'], function () {
    Route::group(['prefix' => 'auth'], function () {
        Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:login');
        Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth:sanctum');

        Route::post('/sso/login', [SsoAuthController::class, 'login'])->middleware('throttle:login');
    });

    Route::group(['middleware' => ['auth:sanctum', 'check.competition', 'cache.auth.user']], function () {
        Route::group(['prefix' => 'users'], function () {
            Route::get('/', [UserController::class, 'index']);
            Route::get('/me', [UserController::class, 'me']);
            Route::get('/{id}/show', [UserController::class, 'show']);
            Route::post('/profile-pic', [UserController::class, 'profilePic']);
            Route::get('/leaderboard', [UserController::class, 'leaderboard']);
        });

        Route::get('/wallet/card', [WalletController::class, 'links'])->middleware('throttle:10,1');
        // Its own counter: opening the card must not use up the wallet link's limit.
        Route::get('/wallet/pin', [WalletController::class, 'pin']);
        Route::post('/wallet/qr', [WalletController::class, 'qr'])->middleware('throttle:30,1,wallet-qr');

        Route::group(['prefix' => 'competitions'], function () {
            Route::get('/', [CompetitionController::class, 'index'])->name('api.competitions.index');
        });

        Route::group(['prefix' => 'quizzes'], function () {
            Route::get('/', [QuizController::class, 'index']);
        });

        Route::group(['prefix' => 'questions'], function () {
            Route::get('/', [QuizQuestionController::class, 'index'])->name('api.questions.index');
        });

        Route::group(['prefix' => 'user-answers'], function () {
            Route::post('/', [UserAnswerController::class, 'store']);
        });

        Route::group(['prefix' => 'rewards'], function () {
            Route::get('/', [RewardController::class, 'index']);
        });

        Route::group(['prefix' => 'orders'], function () {
            Route::get('/', [OrderController::class, 'index']);
            Route::get('/my-orders', [OrderController::class, 'myOrders']);
            Route::post('/', [OrderController::class, 'create'])->middleware('throttle:20,1');
        });

        Route::group(['prefix' => 'bonus-penalties'], function () {
            Route::get('/', [BonusPenaltyController::class, 'index']);
            Route::post('/', [BonusPenaltyController::class, 'store'])->middleware('throttle:20,1');
            Route::get('/{id}', [BonusPenaltyController::class, 'show']);
        });

        Route::group(['prefix' => 'point-transfers'], function () {
            Route::get('/my-transfers', [PointTransferController::class, 'myTransfers']);
            Route::get('/family-members', [PointTransferController::class, 'getFamilyMembers']);
            Route::get('/max-transferable', [PointTransferController::class, 'getMaxTransferablePoints']);
            Route::post('/request', [PointTransferController::class, 'requestTransfer'])->middleware('throttle:10,1');
            Route::post('/validate', [PointTransferController::class, 'validateTransfer'])->middleware('throttle:30,1');
            Route::get('/{id}', [PointTransferController::class, 'show']);
        });

        Route::group(['prefix' => 'fcm-tokens'], function () {
            Route::post('/', [FcmTokenController::class, 'store']);
            Route::delete('/', [FcmTokenController::class, 'destroy']);
        });

        Route::group(['prefix' => 'notifications'], function () {
            Route::get('/', [NotificationController::class, 'index']);
            Route::put('/{id}/read', [NotificationController::class, 'markAsRead']);
            Route::put('/mark-all-read', [NotificationController::class, 'markAllAsRead']);
        });

        Route::get('/about_us', [SettingController::class, 'aboutUs']);
        Route::get('/terms', [SettingController::class, 'terms']);

        Route::get('/social-media', [SocialMediaController::class, 'index']);
        Route::get('/info-videos', [InfoVideoController::class, 'index']);
    });

    Route::get('/quizzes/dropdown/{id}', [QuizController::class, 'dropdown'])->middleware('auth:sanctum');
    Route::get('/versions', [SettingController::class, 'getVersions']);
};

$appRoutes();
Route::prefix('v1')->name('v1.')->group($appRoutes);

// Not versioned: issued Apple Wallet passes and signed download links hold these.

Route::get('/wallet/apple/{user}', [WalletController::class, 'applePass'])
    ->middleware('signed:relative')
    ->name('api.wallet.apple');

Route::controller(AppleWalletDeviceController::class)
    ->prefix('wallet/apple-service/v1/devices/{device}/registrations/{passType}/{serial}')
    ->group(function () {
        Route::post('/', 'register');
        Route::delete('/', 'unregister');
    });

// });
