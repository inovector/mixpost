<?php

namespace Inovector\Mixpost\Concerns;

use Illuminate\Support\Facades\Config;

trait UsesPasswordBroker
{
    use UsesUserModel;

    /**
     * The password broker finds users through the application's user provider, which may hold
     * another model than the one Mixpost works with, so it is pointed at Mixpost's for the call.
     */
    protected function withMixpostUsers(callable $callback): mixed
    {
        $appUserModel = Config::get('auth.providers.users.model');

        Config::set('auth.providers.users.model', self::getUserClass());

        try {
            return $callback();
        } finally {
            Config::set('auth.providers.users.model', $appUserModel);
        }
    }
}
