<?php

namespace Inovector\Mixpost\SocialProviders\Meta\Concerns;

use Inovector\Mixpost\Facades\ServiceManager;
use Inovector\Mixpost\Services\FacebookService;

trait ManagesConfig
{
    public static function getApiVersionConfig(): string
    {
        $versions = FacebookService::versions();

        $version = ServiceManager::get('facebook', 'configuration.api_version');

        // A version Meta has retired no longer answers, so fall back to the default one.
        return in_array($version, $versions, true) ? $version : current($versions);
    }
}
