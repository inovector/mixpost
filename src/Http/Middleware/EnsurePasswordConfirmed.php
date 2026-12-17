<?php

namespace Inovector\Mixpost\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Concerns\ConfirmsPasswords;

// Changes to how a user signs in ask for their password again, unless it was confirmed lately.
class EnsurePasswordConfirmed
{
    use ConfirmsPasswords;

    public function handle(Request $request, Closure $next)
    {
        if (! $this->passwordConfirmed()) {
            throw ValidationException::withMessages([
                'confirm_password' => ['Please confirm your password to continue.'],
            ]);
        }

        return $next($request);
    }
}
