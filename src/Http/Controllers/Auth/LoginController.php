<?php

namespace Inovector\Mixpost\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Illuminate\Routing\Pipeline;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Actions\Auth\AttemptToAuthenticate;
use Inovector\Mixpost\Actions\Auth\EnsureLoginIsNotThrottled;
use Inovector\Mixpost\Actions\Auth\PrepareAuthenticatedSession;
use Inovector\Mixpost\Actions\Auth\RedirectIfTwoFactorAuthenticatable;
use Inovector\Mixpost\Concerns\UsesUserModel;
use Inovector\Mixpost\Features;
use Inovector\Mixpost\Http\Requests\LoginRequest;

class LoginController extends Controller
{
    use UsesUserModel;

    public function create(): Response|RedirectResponse
    {
        if (! self::getUserClass()::exists()) {
            return redirect()->route('mixpost.installation');
        }

        return Inertia::render('Auth/Login', [
            'isForgotPasswordEnabled' => Features::isForgotPasswordEnabled(),
        ]);
    }

    public function store(LoginRequest $request): RedirectResponse
    {
        return (new Pipeline(app()))->send($request)->through(array_filter([
            EnsureLoginIsNotThrottled::class,
            Features::isTwoFactorAuthEnabled() ? RedirectIfTwoFactorAuthenticatable::class : null,
            AttemptToAuthenticate::class,
            PrepareAuthenticatedSession::class,
        ]))->then(fn () => redirect()->intended(route('mixpost.dashboard')));
    }
}
