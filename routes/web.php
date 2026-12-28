<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\Route;
use Inovector\Mixpost\Http\Controllers\AccountEntitiesController;
use Inovector\Mixpost\Http\Controllers\AccountsController;
use Inovector\Mixpost\Http\Controllers\AddAccountController;
use Inovector\Mixpost\Http\Controllers\AnalyticsController;
use Inovector\Mixpost\Http\Controllers\Auth\InstallationController;
use Inovector\Mixpost\Http\Controllers\Auth\LoginController;
use Inovector\Mixpost\Http\Controllers\Auth\NewPasswordController;
use Inovector\Mixpost\Http\Controllers\Auth\PasswordResetLinkController;
use Inovector\Mixpost\Http\Controllers\Auth\TwoFactorLoginController;
use Inovector\Mixpost\Http\Controllers\AuthenticatedController;
use Inovector\Mixpost\Http\Controllers\CalendarController;
use Inovector\Mixpost\Http\Controllers\CallbackSocialProviderController;
use Inovector\Mixpost\Http\Controllers\ConfirmPasswordController;
use Inovector\Mixpost\Http\Controllers\CreateMastodonAppController;
use Inovector\Mixpost\Http\Controllers\CreatePixelfedAppController;
use Inovector\Mixpost\Http\Controllers\GenerateBlueskyPrivateKeyController;
use Inovector\Mixpost\Http\Controllers\BlueskyOauthMetaController;
use Inovector\Mixpost\Http\Controllers\DeletePostsController;
use Inovector\Mixpost\Http\Controllers\DuplicatePostController;
use Inovector\Mixpost\Http\Controllers\HomeController;
use Inovector\Mixpost\Http\Controllers\MediaController;
use Inovector\Mixpost\Http\Controllers\MediaDownloadExternalController;
use Inovector\Mixpost\Http\Controllers\MediaFetchGifsController;
use Inovector\Mixpost\Http\Controllers\MediaFetchStockController;
use Inovector\Mixpost\Http\Controllers\MediaFetchUploadsController;
use Inovector\Mixpost\Http\Controllers\MediaUploadFileController;
use Inovector\Mixpost\Http\Controllers\PostsController;
use Inovector\Mixpost\Http\Controllers\ProfileController;
use Inovector\Mixpost\Http\Controllers\ReportsController;
use Inovector\Mixpost\Http\Controllers\SchedulePostController;
use Inovector\Mixpost\Http\Controllers\ServerAppsController;
use Inovector\Mixpost\Http\Controllers\ServicesController;
use Inovector\Mixpost\Http\Controllers\SettingsController;
use Inovector\Mixpost\Http\Controllers\SystemLogsController;
use Inovector\Mixpost\Http\Controllers\SystemStatusController;
use Inovector\Mixpost\Http\Controllers\UpgradeController;
use Inovector\Mixpost\Http\Controllers\TagsController;
use Inovector\Mixpost\Http\Controllers\TwoFactorAuthController;
use Inovector\Mixpost\Http\Controllers\UpdateAuthUserController;
use Inovector\Mixpost\Http\Controllers\UpdateAuthUserPasswordController;
use Inovector\Mixpost\Http\Controllers\UpdateAuthUserPreferencesController;
use Inovector\Mixpost\Http\Controllers\UpdatePostScheduledAtController;
use Inovector\Mixpost\Http\Middleware\Auth as MixpostAuthMiddleware;
use Inovector\Mixpost\Http\Middleware\BlueskyService as BlueskyServiceMiddleware;
use Inovector\Mixpost\Http\Middleware\EnsurePasswordConfirmed;
use Inovector\Mixpost\Http\Middleware\HandleInertiaRequests;
use Inovector\Mixpost\Http\Middleware\RedirectIfAuthenticated;
use Inovector\Mixpost\Features;
use Inovector\Mixpost\Util;

// Signing in, the first run and resetting a password are for guests.
Route::middleware(['web', RedirectIfAuthenticated::class, HandleInertiaRequests::class])
    ->prefix(Util::corePath())
    ->name('mixpost.')
    ->group(function () {
        Route::get('login', [LoginController::class, 'create'])->name('login');
        Route::post('login', [LoginController::class, 'store']);

        Route::get('installation', [InstallationController::class, 'create'])->name('installation');
        Route::post('installation', [InstallationController::class, 'store']);

        if (Features::isTwoFactorAuthEnabled()) {
            Route::get('two-factor-login', [TwoFactorLoginController::class, 'create'])->name('two-factor.login');
            Route::post('two-factor-login', [TwoFactorLoginController::class, 'store'])->middleware('throttle:6,1,mixpost-two-factor-login');
        }

        if (Features::isForgotPasswordEnabled()) {
            Route::get('forgot-password', [PasswordResetLinkController::class, 'create'])->name('password.request');
            Route::post('forgot-password', [PasswordResetLinkController::class, 'store'])->middleware('throttle:10,1,mixpost-forgot-password')->name('password.email');
            Route::get('reset-password/{token}', [NewPasswordController::class, 'create'])->name('password.reset');
            Route::post('reset-password', [NewPasswordController::class, 'store'])->middleware('throttle:10,1,mixpost-reset-password')->name('password.store');
        }
    });

$middleware = [
    'web',
    MixpostAuthMiddleware::class,
    HandleInertiaRequests::class,
];

Route::middleware($middleware)
    ->prefix(Util::corePath())
    ->name('mixpost.')
    ->group(function () {
        Route::get('/', HomeController::class)->name('dashboard');
        Route::get('analytics/{account?}', AnalyticsController::class)->name('analytics');
        Route::get('reports', ReportsController::class)->name('reports');

        Route::prefix('accounts')->name('accounts.')->group(function () {
            Route::get('/', [AccountsController::class, 'index'])->name('index');
            Route::post('add/{provider}', AddAccountController::class)->name('add');
            Route::put('update/{account}', [AccountsController::class, 'update'])->name('update');
            Route::delete('{account}', [AccountsController::class, 'delete'])->name('delete');

            Route::prefix('entities')->name('entities.')->group(function () {
                Route::get('{provider}', [AccountEntitiesController::class, 'index'])->name('index');
                Route::post('{provider}', [AccountEntitiesController::class, 'store'])->name('store');
            });
        });

        Route::prefix('posts')->name('posts.')->group(function () {
            Route::get('/', [PostsController::class, 'index'])->name('index');
            Route::get('create/{schedule_at?}', [PostsController::class, 'create'])
                ->name('create')
                ->where('schedule_at', '^(\d{4})-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01]) (0\d|1\d|2[0-3]):([0-5]\d)$');
            Route::post('store', [PostsController::class, 'store'])->name('store');
            Route::get('{post}', [PostsController::class, 'edit'])->name('edit');
            Route::put('{post}', [PostsController::class, 'update'])->name('update');
            Route::patch('{post}/scheduled-at', UpdatePostScheduledAtController::class)->name('scheduledAt');
            Route::delete('{post}', [PostsController::class, 'destroy'])->name('delete');

            Route::post('schedule/{post}', SchedulePostController::class)->name('schedule');
            Route::post('duplicate/{post}', DuplicatePostController::class)->name('duplicate');
            Route::delete('/', DeletePostsController::class)->name('multipleDelete');
        });

        Route::get('calendar/{date?}/{type?}', [CalendarController::class, 'index'])
            ->name('calendar')
            ->where('date', '^\d{4}-(0[1-9]|1[0-2])-(0[1-9]|[12]\d|3[01])$')
            ->where('type', '^(?:month|week)$');

        Route::prefix('media')->name('media.')->group(function () {
            Route::get('/', [MediaController::class, 'index'])->name('index');
            Route::delete('/', [MediaController::class, 'destroy'])->name('delete');
            Route::get('fetch/uploaded', MediaFetchUploadsController::class)->name('fetchUploads');
            Route::get('fetch/stock', MediaFetchStockController::class)->name('fetchStock');
            Route::get('fetch/gifs', MediaFetchGifsController::class)->name('fetchGifs');
            Route::post('download', MediaDownloadExternalController::class)->name('download');
            Route::post('upload', MediaUploadFileController::class)->name('upload');
            Route::put('{media}', [MediaController::class, 'update'])->name('update');
        });

        Route::prefix('tags')->name('tags.')->group(function () {
            Route::post('/', [TagsController::class, 'store'])->name('store');
            Route::put('{tag}', [TagsController::class, 'update'])->name('update');
            Route::delete('{tag}', [TagsController::class, 'destroy'])->name('delete');
        });

        Route::prefix('profile')->name('profile.')->group(function () {
            Route::get('/', [ProfileController::class, 'index'])->name('index');
            Route::put('user', UpdateAuthUserController::class)->middleware('throttle:10,1,mixpost-current-password')->name('updateUser');
            Route::put('password', UpdateAuthUserPasswordController::class)->middleware('throttle:10,1,mixpost-current-password')->name('updatePassword');
            Route::put('preferences', UpdateAuthUserPreferencesController::class)->name('updatePreferences');
            Route::post('confirm-password', ConfirmPasswordController::class)->middleware('throttle:10,1,mixpost-current-password')->name('confirmPassword');

            if (Features::isTwoFactorAuthEnabled()) {
                Route::prefix('two-factor-auth')
                    ->name('two-factor-auth.')
                    ->middleware(EnsurePasswordConfirmed::class)
                    ->group(function () {
                        Route::post('enable', [TwoFactorAuthController::class, 'enable'])->name('enable');
                        Route::post('confirm', [TwoFactorAuthController::class, 'confirm'])->name('confirm');
                        Route::get('recovery-codes', [TwoFactorAuthController::class, 'showRecoveryCodes'])->name('showRecoveryCodes');
                        Route::post('regenerate-recovery-codes', [TwoFactorAuthController::class, 'regenerateRecoveryCodes'])->name('regenerateRecoveryCodes');
                        Route::delete('disable', [TwoFactorAuthController::class, 'disable'])->name('disable');
                    });
            }
        });

        Route::prefix('admin')->group(function () {
            Route::get('/', fn () => redirect()->route('mixpost.services.index'))->name('admin');

            Route::prefix('settings')->name('settings.')->group(function () {
                Route::get('/', [SettingsController::class, 'index'])->name('index');
                Route::put('/', [SettingsController::class, 'update'])->name('update');
            });

            Route::prefix('services')->name('services.')->group(function () {
                Route::get('/', [ServicesController::class, 'index'])->name('index');
                Route::put('{service}', [ServicesController::class, 'update'])->name('update');

                Route::post('create-mastodon-app', CreateMastodonAppController::class)->name('createMastodonApp');
                Route::post('create-pixelfed-app', CreatePixelfedAppController::class)->name('createPixelfedApp');
                Route::post('generate-bluesky-private-key', GenerateBlueskyPrivateKeyController::class)->name('generateBlueskyPrivateKey');

                Route::delete('delete-mastodon-service', [ServerAppsController::class, 'destroy'])
                    ->defaults('provider', 'mastodon')
                    ->name('deleteMastodonService');
                Route::post('recreate-mastodon-service', [ServerAppsController::class, 'recreate'])
                    ->defaults('provider', 'mastodon')
                    ->name('recreateMastodonService');
                Route::delete('delete-pixelfed-service', [ServerAppsController::class, 'destroy'])
                    ->defaults('provider', 'pixelfed')
                    ->name('deletePixelfedService');
                Route::post('recreate-pixelfed-service', [ServerAppsController::class, 'recreate'])
                    ->defaults('provider', 'pixelfed')
                    ->name('recreatePixelfedService');
            });

            Route::get('upgrade', UpgradeController::class)->name('upgrade');

            Route::prefix('system')->name('system.')->group(function () {
                Route::get('status', SystemStatusController::class)->name('status');

                Route::prefix('logs')->name('logs.')->group(function () {
                    Route::get('/', [SystemLogsController::class, 'index'])->name('index');
                    Route::get('download', [SystemLogsController::class, 'download'])->name('download');
                    Route::delete('clear', [SystemLogsController::class, 'clear'])->name('clear');
                });
            });
        });

        Route::get('refresh-csrf-token', function (Request $request) {
            $request->session()->regenerateToken();

            return response(Config::get('app.name'));
        })->name('refreshCsrfToken');

        Route::post('logout', [AuthenticatedController::class, 'destroy'])
            ->name('logout');
    });

// The callback URLs are registered with the social apps, so they can keep a prefix of their own.
Route::middleware($middleware)
    ->prefix(Util::callbackPath())
    ->name('mixpost.')
    ->group(function () {
        Route::get('callback/{provider}', CallbackSocialProviderController::class)->name('callbackSocialProvider');
    });

// Bluesky reads the client metadata and the public key from these URLs, without signing in.
Route::middleware(BlueskyServiceMiddleware::class)
    ->prefix(Util::callbackPath().'/bluesky/oauth')
    ->name('mixpost.blueskyOauth.')
    ->group(function () {
        Route::get('client-metadata.json', [BlueskyOauthMetaController::class, 'clientMeta'])->name('clientMeta');
        Route::get('jwks', [BlueskyOauthMetaController::class, 'jwks'])->name('jwks');
    });
