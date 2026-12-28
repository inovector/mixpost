<?php

namespace Inovector\Mixpost\Listeners;

use Illuminate\Auth\Events\Login;
use Inovector\Mixpost\Concerns\UsesAuth;
use Inovector\Mixpost\Support\SessionPassword;

class RememberSessionPassword
{
    use UsesAuth;

    public function handle(Login $event): void
    {
        $request = request();

        if ($event->guard === self::getAuthGuardName() && $request->hasSession()) {
            SessionPassword::remember($request->session(), $event->user);
        }
    }
}
