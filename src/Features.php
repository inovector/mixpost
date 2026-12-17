<?php

namespace Inovector\Mixpost;

class Features
{
    public static function isTwoFactorAuthEnabled(): bool
    {
        return (bool) Util::config('features.two_factor_auth', false);
    }

    public static function isForgotPasswordEnabled(): bool
    {
        return (bool) Util::config('features.forgot_password', false);
    }
}
