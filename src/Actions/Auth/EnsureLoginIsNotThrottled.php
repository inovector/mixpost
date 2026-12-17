<?php

namespace Inovector\Mixpost\Actions\Auth;

use Illuminate\Auth\Events\Lockout;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Support\LoginRateLimiter;
use Symfony\Component\HttpFoundation\Response;

class EnsureLoginIsNotThrottled
{
    public function __construct(protected readonly LoginRateLimiter $limiter) {}

    public function handle(Request $request, callable $next)
    {
        if (! $this->limiter->tooManyAttempts($request)) {
            return $next($request);
        }

        event(new Lockout($request));

        $seconds = $this->limiter->availableIn($request);

        throw ValidationException::withMessages([
            'email' => [
                trans('auth.throttle', [
                    'seconds' => $seconds,
                    'minutes' => ceil($seconds / 60),
                ]),
            ],
        ])->status(Response::HTTP_TOO_MANY_REQUESTS);
    }
}
