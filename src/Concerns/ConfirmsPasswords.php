<?php

namespace Inovector\Mixpost\Concerns;

trait ConfirmsPasswords
{
    public function confirmPassword(): void
    {
        session(['auth.password_confirmed_at' => time()]);
    }

    protected function passwordConfirmed(?int $maximumSecondsSinceConfirmation = null): bool
    {
        $maximumSecondsSinceConfirmation = $maximumSecondsSinceConfirmation ?: config('auth.password_timeout', 900);

        return (time() - session('auth.password_confirmed_at', 0)) < $maximumSecondsSinceConfirmation;
    }
}
