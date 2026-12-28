<?php

namespace Inovector\Mixpost\Actions\Auth;

use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Concerns\UsesAuth;
use Inovector\Mixpost\Concerns\UsesUserModel;
use Inovector\Mixpost\Support\LoginRateLimiter;

class RedirectIfTwoFactorAuthenticatable
{
    use UsesAuth;
    use UsesUserModel;

    public function __construct(protected readonly LoginRateLimiter $limiter) {}

    public function handle(Request $request, callable $next)
    {
        $user = self::getUserClass()::where('email', $request->input('email'))->first();

        if (! $user?->hasTwoFactorAuthEnabled()) {
            return $next($request);
        }

        // The password is checked here, before asking for a code, so the code step is only
        // reached with the right password.
        if (! self::getAuthGuard()->getProvider()->validateCredentials($user, ['password' => (string) $request->input('password')])) {
            $this->limiter->increment($request);

            throw ValidationException::withMessages([
                'email' => [trans('auth.failed')],
            ]);
        }

        $this->limiter->clear($request);

        $request->session()->put([
            'login.id' => $user->getKey(),
            'login.remember' => $request->boolean('remember'),
            'login.expires_at' => Carbon::now('UTC')->addMinutes(10)->getTimestamp(),
        ]);

        return redirect()->route('mixpost.two-factor.login');
    }
}
