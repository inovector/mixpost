<?php

use Inovector\Mixpost\Actions\UpdateOrCreateService;
use Inovector\Mixpost\Services\FacebookService;
use Inovector\Mixpost\SocialProviders\Meta\MetaProvider;

it('uses the saved Facebook API version', function () {
    (new UpdateOrCreateService)('facebook', [
        'client_id' => '222',
        'client_secret' => 'secret-fb',
        'api_version' => 'v24.0',
    ], true);

    expect(MetaProvider::getApiVersionConfig())->toBe('v24.0');
});

it('falls back to the default Facebook API version when the saved one was retired', function () {
    (new UpdateOrCreateService)('facebook', [
        'client_id' => '222',
        'client_secret' => 'secret-fb',
        'api_version' => 'v18.0',
    ], true);

    expect(MetaProvider::getApiVersionConfig())->toBe(current(FacebookService::versions()));
});

it('uses the default Facebook API version when none is configured', function () {
    expect(MetaProvider::getApiVersionConfig())->toBe('v27.0');
});
