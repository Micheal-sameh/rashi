<?php

use App\Http\Controllers\AuditLogController;
use App\Http\Controllers\Auth\AvarewaseSsoController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BonusPenaltyController;
use App\Http\Controllers\CompetitionController;
use App\Http\Controllers\FamilyController;
use App\Http\Controllers\ForgotPasswordController;
use App\Http\Controllers\GroupController;
use App\Http\Controllers\InfoVideoController;
use App\Http\Controllers\MemberCardController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\OrderController;
use App\Http\Controllers\PointTransferController;
use App\Http\Controllers\QuizController;
use App\Http\Controllers\QuizQuestionController;
use App\Http\Controllers\RedeemController;
use App\Http\Controllers\RewardController;
use App\Http\Controllers\ServiceController;
use App\Http\Controllers\SettingController;
use App\Http\Controllers\SocialMediaController;
use App\Http\Controllers\UserController;
use App\Http\Controllers\UserHistoryController;
use App\Http\Controllers\WebAppController;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Web Routes
|--------------------------------------------------------------------------
|
| Here is where you can register web routes for your application. These
| routes are loaded by the RouteServiceProvider and all of them will
| be assigned to the "web" middleware group. Make something great!
|
*/

// One-off Google Drive authorization helper — admin-only so the public
// internet can't reach it (the admin signs in first, then Google redirects here).
Route::middleware(['auth', 'role:admin'])->get('/oauth2callback', function () {
    $code = request('code');
    if ($code) {
        return view('google-drive-callback', ['code' => $code]);
    }

    return 'No authorization code received';
});

// The root opens the web app.
Route::get('/', fn () => redirect()->route('webapp'));

// The admin dashboard. Signing in and the admin check happen on the page it opens.
Route::get('/admin', fn () => redirect()->to(auth()->user()?->panelHome() ?? route('competitions.index')));

Route::get('/manifest.webmanifest', function () {
    $logoUrl = Cache::remember('app_logo_url', 3600, function () {
        $logo = \App\Models\Setting::where('name', 'logo')->first();

        // An empty string (no uploaded logo) must fall back too, not only null.
        return $logo?->getFirstMediaUrl('app_logo') ?: asset('default-logo.png');
    });
    $logoUrl = $logoUrl ?: asset('default-logo.png');
    $absoluteLogoUrl = filter_var($logoUrl, FILTER_VALIDATE_URL) ? $logoUrl : url($logoUrl);

    return response()->json([
        'name' => config('app.name'),
        'short_name' => config('app.name'),
        'start_url' => route('loginPage'),
        'scope' => '/',
        'display' => 'standalone',
        'background_color' => '#f7f9fb',
        'theme_color' => '#2e7d32',
        'icons' => [
            ['src' => $absoluteLogoUrl, 'sizes' => '192x192', 'type' => 'image/png'],
            ['src' => $absoluteLogoUrl, 'sizes' => '512x512', 'type' => 'image/png'],
        ],
    ])->header('Content-Type', 'application/manifest+json');
})->name('pwa.manifest');

// The web version of the mobile app. Its screens are in the URL fragment, so this
// is the only page under /app. Its helpers live under /me because the production
// proxy sends paths below /app/ to the websocket server.
Route::get('/app', [WebAppController::class, 'show'])->name('webapp');

Route::prefix('me/app')->group(function () {
    Route::get('/login', [AvarewaseSsoController::class, 'redirectWebApp'])->name('webapp.login');

    Route::middleware('auth:member')->group(function () {
        Route::post('/token', [WebAppController::class, 'token'])->name('webapp.token');
        Route::post('/switch', [WebAppController::class, 'switchAccount'])->name('webapp.switch');
        Route::post('/logout', [WebAppController::class, 'logout'])->name('webapp.logout');
    });
});

// Members' page: their points card and the wallet buttons. Uses its own guard.
Route::prefix('me')->group(function () {
    Route::get('/login', [MemberCardController::class, 'login'])->name('member.login');
    Route::get('/login/sso', [AvarewaseSsoController::class, 'redirectMember'])->name('member.sso');
    Route::get('/manifest.webmanifest', [MemberCardController::class, 'manifest'])->name('member.manifest');

    Route::middleware('auth:member')->group(function () {
        Route::get('/card', [MemberCardController::class, 'show'])->name('member.card')->middleware('throttle:30,1');
        Route::get('/card/apple', [MemberCardController::class, 'applePass'])->name('member.card.apple')->middleware('throttle:10,1');
        Route::post('/logout', [MemberCardController::class, 'logout'])->name('member.logout');
    });
});

Route::group(['middleware' => ['setlocale']], function () {
    // Language change routes (optional, if you want to switch languages via URL)
    Route::get('/lang/{lang}', function ($lang) {
        // You can redirect to a page after changing the language
        session(['lang' => $lang]);  // Store the language in session

        return redirect()->back();
    })->whereIn('lang', ['en', 'ar'])->name('lang.switch');

    // The SSO has this callback address registered, so it does not move under /admin.
    Route::get('/auth/login/avarewase/callback', [AvarewaseSsoController::class, 'callback'])->name('avarewase.callback');

    // Old bookmarks of the sign-in page.
    Route::get('/auth/login', fn () => redirect()->route('loginPage'));

    Route::prefix('admin/auth')->group(function () {
        Route::get('/login', [AuthController::class, 'loginPage'])->name('loginPage');
        Route::post('/login', [AuthController::class, 'login'])->name('login')->middleware('throttle:login');
        Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

        Route::get('/login/avarewase', [AvarewaseSsoController::class, 'redirect'])->name('avarewase.login');

        // Password Reset Routes
        Route::get('/forgot-password', [ForgotPasswordController::class, 'showLinkRequestForm'])->name('password.request');
        Route::post('/forgot-password', [ForgotPasswordController::class, 'sendResetLinkEmail'])->name('password.email')->middleware('throttle:login');
        Route::get('/reset-password/{token}', [ForgotPasswordController::class, 'showResetForm'])->name('password.reset');
        Route::post('/reset-password', [ForgotPasswordController::class, 'reset'])->name('password.update')->middleware('throttle:login');
    });

    // Dashboard addresses from before it moved under /admin: bookmarks, cards already
    // saved to a wallet, and the page remembered by a sign-in that was under way.
    Route::get('/{section}/{rest?}', fn () => redirect()->to(
        url('admin/'.request()->path()).(request()->getQueryString() ? '?'.request()->getQueryString() : '')
    ))->where([
        'section' => 'users|competitions|quizzes|questions|settings|services|groups|rewards|orders|bonus-penalties|point-transfers|notifications|about_us|terms|audit-logs|social-media|info-videos|families|user-history',
        'rest' => '.*',
    ]);

    // Open to reward agents as well as admins.
    Route::prefix('admin')->middleware(['auth', 'role:admin|reward_agent'])->group(function () {
        Route::get('/redeem', [RedeemController::class, 'show'])->name('redeem.show');
        Route::post('/redeem', [RedeemController::class, 'store'])->name('redeem.store');
        // The address on members' wallet cards, so it stays. It forwards a scan to the redeem page.
        Route::get('/bonus-penalties/create', [BonusPenaltyController::class, 'create'])->name('bonus-penalties.create');
    });

    // The dashboard.
    Route::prefix('admin')->middleware(['auth', 'role:admin'])->group(function () {
        Route::prefix('users')->group(function () {
            Route::get('/', [UserController::class, 'index'])->name('users.index');
            Route::get('/admins', [UserController::class, 'admins'])->name('users.admins');
            Route::get('/{id}/show', [UserController::class, 'show'])->name('users.show');
            Route::get('/leaderboard', [UserController::class, 'leaderboard'])->name('users.leaderboard');
            Route::get('/leaderboard/export', [UserController::class, 'exportLeaderboard'])->name('users.leaderboard.export');
            Route::get('/export', [UserController::class, 'exportUsers'])->name('users.export');
            Route::put('/{id}/update-groups', [UserController::class, 'updateGroups'])->name('users.updateGroups');
            Route::put('/{id}/update-role', [UserController::class, 'updateRole'])->name('users.updateRole');
            Route::delete('/{id}/card-pin', [UserController::class, 'resetCardPin'])->name('users.resetCardPin');
            Route::delete('/{id}/card-code', [UserController::class, 'resetCardCode'])->name('users.resetCardCode');
        });

        Route::prefix('competitions')->group(function () {
            Route::get('/', [CompetitionController::class, 'index'])->name('competitions.index');
            Route::get('/create', [CompetitionController::class, 'create'])->name('competitions.create');
            Route::get('/download-example-excel', [CompetitionController::class, 'downloadExampleExcel'])->name('competitions.downloadExampleExcel');
            Route::get('/{id}/edit', [CompetitionController::class, 'edit'])->name('competitions.edit');
            Route::get('/{id}/quizzes-flowchart', [CompetitionController::class, 'quizzesFlowchart'])->name('competitions.quizzesFlowchart');
            Route::get('/{id}/user-answers', [CompetitionController::class, 'userAnswers'])->name('competitions.userAnswers');
            Route::get('/{id}/leaderboard/export', [CompetitionController::class, 'exportLeaderboard'])->name('competitions.leaderboard.export');
            // Also emails the spreadsheet, so it needs the CSRF token a POST carries.
            Route::post('/{id}/leaderboard/export', [CompetitionController::class, 'exportLeaderboard'])
                ->middleware('throttle:5,1')->name('competitions.leaderboard.send');
            Route::get('/{id}/export', [CompetitionController::class, 'exportCompetition'])->name('competitions.export');
            // Route::post('/change-status', [CompetitionController::class, 'changeStatus'])->name('competitions.changeStatus');
            Route::post('/', [CompetitionController::class, 'store'])->name('competitions.store');
            Route::post('/{id}/upload-quizzes', [CompetitionController::class, 'uploadQuizzes'])->name('competitions.uploadQuizzes');
            Route::put('/{id}/cancel', [CompetitionController::class, 'cancel'])->name('competitions.cancel');
            Route::put('/{id}/change-status', [CompetitionController::class, 'changeStatus'])->name('competitions.changeStatus');
            Route::put('/{id}/set-active', [CompetitionController::class, 'setActive'])->name('competitions.setActive');
            Route::put('/{id}', [CompetitionController::class, 'update'])->name('competitions.update');
        });

        Route::prefix('quizzes')->group(function () {
            Route::get('/', [QuizController::class, 'index'])->name('quizzes.index');
            Route::get('/create', [QuizController::class, 'create'])->name('quizzes.create');
            Route::get('/{id}/edit', [QuizController::class, 'edit'])->name('quizzes.edit');
            Route::post('/', [QuizController::class, 'store'])->name('quizzes.store');
            Route::put('/{id}', [QuizController::class, 'update'])->name('quizzes.update');
            Route::get('/dropdown/{id}', [QuizController::class, 'dropdown'])->name('quizzes.dropdown');
            Route::delete('/{id}', [QuizController::class, 'delete'])->name('quizzes.delete');
        });

        Route::prefix('questions')->group(function () {
            Route::get('/', [QuizQuestionController::class, 'index'])->name('questions.index');
            Route::get('/create', [QuizQuestionController::class, 'create'])->name('questions.create');
            Route::get('/{id}/edit', [QuizQuestionController::class, 'edit'])->name('questions.edit');
            Route::post('/', [QuizQuestionController::class, 'store'])->name('questions.store');
            Route::put('/{id}', [QuizQuestionController::class, 'update'])->name('questions.update');
            Route::delete('/{id}', [QuizQuestionController::class, 'delete'])->name('questions.delete');
        });

        Route::prefix('settings')->group(function () {
            Route::get('/', [SettingController::class, 'index'])->name('settings.index');
            Route::put('/', [SettingController::class, 'update'])->name('settings.update');
            Route::post('/delete-all-tokens', [SettingController::class, 'deleteAllTokens'])->middleware('throttle:5,1')->name('settings.deleteAllTokens');
        });

        Route::prefix('services')->group(function () {
            Route::get('/', [ServiceController::class, 'index'])->name('services.index');
            Route::get('/{id}', [ServiceController::class, 'show'])->name('services.show');
        });

        Route::prefix('groups')->group(function () {
            Route::get('/', [GroupController::class, 'index'])->name('groups.index');
            Route::get('/competitions', [GroupController::class, 'competitions'])->name('groups.competitions');
            Route::get('/competitions/export-pdf', [GroupController::class, 'competitionsExportPdf'])->name('groups.competitions.exportPdf');
            Route::get('/create', [GroupController::class, 'create'])->name('groups.create');
            Route::get('/{id}/edit', [GroupController::class, 'edit'])->name('groups.edit');
            Route::get('/{id}/users-edit', [GroupController::class, 'usersedit'])->name('groups.usersedit');
            Route::put('/{id}', [GroupController::class, 'update'])->name('groups.update');
            Route::put('/{id}/update-users', [GroupController::class, 'updateUsers'])->name('groups.updateUsers');
            Route::post('/', [GroupController::class, 'store'])->name('groups.store');
        });
        Route::prefix('rewards')->group(function () {
            Route::get('/', [RewardController::class, 'index'])->name('rewards.index');
            Route::get('/create', [RewardController::class, 'create'])->name('rewards.create');
            Route::put('/{id}/add-quantity', [RewardController::class, 'addQuantity'])->name('rewards.addQuantity');
            Route::put('/{id}/cancel', [RewardController::class, 'cancel'])->name('rewards.cancel');
            Route::put('/{id}/activate', [RewardController::class, 'activate'])->name('rewards.activate');
            Route::post('/', [RewardController::class, 'store'])->name('rewards.store');
        });

        Route::prefix('orders')->group(function () {
            Route::get('/', [OrderController::class, 'index'])->name('orders.index');
            Route::put('/received/{id}', [OrderController::class, 'received'])->name('orders.received');
            Route::put('/cancel/{id}', [OrderController::class, 'cancel'])->name('orders.cancel');

            // Route::get('/create', [RewardController::class, 'create'])->name('rewards.create');
            // Route::get('/edit/{id}', [RewardController::class, 'edit'])->name('rewards.edit');
            // Route::put('/{id}/add-quantity', [RewardController::class, 'addQuantity'])->name('rewards.addQuantity');
            // Route::post('/', [RewardController::class, 'store'])->name('rewards.store');
        });

        Route::prefix('bonus-penalties')->group(function () {
            Route::get('/', [BonusPenaltyController::class, 'index'])->name('bonus-penalties.index');
            Route::get('/pending', [BonusPenaltyController::class, 'pendingList'])->name('bonus-penalties.pending');
            Route::post('/{id}/approve', [BonusPenaltyController::class, 'approve'])->name('bonus-penalties.approve');
            Route::delete('/{id}/reject', [BonusPenaltyController::class, 'reject'])->name('bonus-penalties.reject');
            Route::post('/', [BonusPenaltyController::class, 'store'])->name('bonus-penalties.store');
            Route::get('/{id}', [BonusPenaltyController::class, 'show'])->name('bonus-penalties.show');
        });

        Route::prefix('point-transfers')->group(function () {
            Route::middleware('role:admin')->group(function () {
                Route::get('/', [PointTransferController::class, 'index'])->name('point-transfers.index');
                Route::get('/create', [PointTransferController::class, 'create'])->name('point-transfers.create');
                Route::post('/', [PointTransferController::class, 'store'])->name('point-transfers.store');
                Route::post('/get-family-members', [PointTransferController::class, 'getFamilyMembers'])->name('point-transfers.getFamilyMembers');
                Route::post('/validate', [PointTransferController::class, 'validateTransfer'])->name('point-transfers.validate');
                Route::post('/max-transferable', [PointTransferController::class, 'getMaxTransferablePoints'])->name('point-transfers.maxTransferable');
            });

            // Admins or the users involved in the transfer (checked in the controller).
            Route::get('/{id}', [PointTransferController::class, 'show'])->name('point-transfers.show');
        });

        Route::prefix('notifications')->group(function () {
            Route::get('/', [NotificationController::class, 'index'])->name('notifications.index');
            Route::get('/create', [NotificationController::class, 'create'])->name('notifications.create');
            Route::post('/', [NotificationController::class, 'store'])->name('notifications.store');
        });

        Route::prefix('about_us')->group(function () {
            Route::get('/show', [SettingController::class, 'aboutUs'])->name('about_us.show');
            Route::get('/edit', [SettingController::class, 'editAboutUs'])->name('about_us.edit');
            Route::put('/update', [SettingController::class, 'updateAboutUs'])->name('about_us.update');
        });

        Route::prefix('terms')->group(function () {
            Route::get('/show', [SettingController::class, 'terms'])->name('terms.show');
            Route::get('/edit', [SettingController::class, 'editTerms'])->name('terms.edit');
            Route::put('/update', [SettingController::class, 'updateTerms'])->name('terms.update');
        });

        Route::prefix('audit-logs')->group(function () {
            Route::get('/', [AuditLogController::class, 'index'])->name('audit-logs.index');
            Route::get('/{id}', [AuditLogController::class, 'show'])->name('audit-logs.show');
        });

        Route::prefix('social-media')->group(function () {
            Route::get('/', [SocialMediaController::class, 'index'])->name('social-media.index');
            Route::get('/{id}/edit', [SocialMediaController::class, 'edit'])->name('social-media.edit');
            Route::put('/{id}', [SocialMediaController::class, 'update'])->name('social-media.update');
        });

        Route::prefix('info-videos')->group(function () {
            Route::get('/', [InfoVideoController::class, 'index'])->name('info-videos.index');
            Route::get('/create', [InfoVideoController::class, 'create'])->name('info-videos.create');
            Route::post('/', [InfoVideoController::class, 'store'])->name('info-videos.store');
            Route::get('/{id}/edit', [InfoVideoController::class, 'edit'])->name('info-videos.edit');
            Route::put('/{id}', [InfoVideoController::class, 'update'])->name('info-videos.update');
            Route::delete('/{id}', [InfoVideoController::class, 'destroy'])->name('info-videos.destroy');
            Route::post('/update-rank', [InfoVideoController::class, 'updateRank'])->name('info-videos.update-rank');
        });

        Route::prefix('families')->group(function () {
            Route::get('/', [FamilyController::class, 'index'])->name('families.index');
            Route::get('/{familyCode}', [FamilyController::class, 'show'])->name('families.show');
            Route::get('/{familyCode}/export', [FamilyController::class, 'export'])->name('families.export');
        });

        Route::prefix('user-history')->group(function () {
            Route::get('/', [UserHistoryController::class, 'index'])->name('user-history.index');
        });

    });
});
