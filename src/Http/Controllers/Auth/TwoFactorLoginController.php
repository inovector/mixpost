<?php

namespace Inovector\Mixpost\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Concerns\UsesAuth;
use Inovector\Mixpost\Http\Requests\TwoFactorLoginRequest;

class TwoFactorLoginController extends Controller
{
    use UsesAuth;

    public function create(TwoFactorLoginRequest $request): Response|RedirectResponse
    {
        if (! $request->challengedUser()) {
            return redirect()->route('mixpost.login');
        }

        return Inertia::render('Auth/TwoFactorLogin');
    }

    public function store(TwoFactorLoginRequest $request): RedirectResponse
    {
        $user = $request->challengedUser();

        if (! $user) {
            return redirect()->route('mixpost.login');
        }

        if ($code = $request->validRecoveryCode()) {
            $user->twoFactorReplaceRecoveryCode($code);
        } elseif (! $request->hasValidCode()) {
            $field = $request->filled('recovery_code') ? 'recovery_code' : 'code';

            return back()->withErrors([$field => $field === 'code'
                ? 'The provided two factor authentication code was invalid.'
                : 'The provided recovery code was invalid.',
            ]);
        }

        $remember = $request->remember();

        $request->clearChallenge();

        self::getAuthGuard()->login($user, $remember);

        $request->session()->regenerate();

        return redirect()->intended(route('mixpost.dashboard'));
    }
}
