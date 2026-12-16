<?php

namespace Inovector\Mixpost\SocialProviders\Bluesky;

use Illuminate\Support\Arr;
use Illuminate\Support\Str;
use Inovector\Mixpost\Abstracts\SocialProvider;
use Inovector\Mixpost\Concerns\OAuth\RefreshesAccessToken;
use Inovector\Mixpost\Http\Resources\AccountResource;
use Inovector\Mixpost\Services\BlueskyService;
use Inovector\Mixpost\SocialProviders\Bluesky\Concerns\ManagesOAuth;
use Inovector\Mixpost\SocialProviders\Bluesky\Concerns\ManagesResources;
use Inovector\Mixpost\SocialProviders\Bluesky\Concerns\UsesResponseBuilder;
use Inovector\Mixpost\Support\SocialProviderPostConfigs;
use Inovector\Mixpost\Util;

class BlueskyProvider extends SocialProvider
{
    use ManagesOAuth;
    use ManagesResources;
    use RefreshesAccessToken;
    use UsesResponseBuilder;

    public const DEFAULT_SERVER = 'https://bsky.social';

    public array $callbackResponseKeys = ['code'];

    public static function service(): string
    {
        return BlueskyService::class;
    }

    // The defaults hold for a config file published before Bluesky came to Lite.
    public static function postConfigs(): SocialProviderPostConfigs
    {
        return SocialProviderPostConfigs::make()
            ->simultaneousPosting(Util::config('social_provider_options.bluesky.simultaneous_posting_on_multiple_accounts', true))
            ->minTextChar(1)
            ->maxTextChar(Util::config('social_provider_options.bluesky.post_character_limit', 300))
            ->minPhotos(1)
            ->minVideos(1)
            ->minGifs(1)
            ->maxPhotos(Util::config('social_provider_options.bluesky.media_limit.photos', 4))
            ->maxVideos(Util::config('social_provider_options.bluesky.media_limit.videos', 1))
            ->maxGifs(Util::config('social_provider_options.bluesky.media_limit.gifs', 1))
            ->allowMixingMediaTypes(Util::config('social_provider_options.bluesky.allow_mixing', false));
    }

    public static function externalPostUrl(AccountResource $accountResource): string
    {
        // The provider post id is the AT-URI: at://did/app.bsky.feed.post/<rkey>.
        $rkey = Str::afterLast($accountResource->pivot->provider_post_id ?? '', '/');

        if (! $rkey) {
            return '';
        }

        return self::webDomain($accountResource)."/profile/$accountResource->username/post/$rkey";
    }

    public static function externalAccountUrl(AccountResource $accountResource): string
    {
        return self::webDomain($accountResource)."/profile/$accountResource->username";
    }

    // Accounts on the official server open in the Bluesky app.
    private static function webDomain(AccountResource $accountResource): string
    {
        $server = Arr::get($accountResource->data ?? [], 'server', self::DEFAULT_SERVER);

        return $server === self::DEFAULT_SERVER ? 'https://bsky.app' : $server;
    }

    // The metadata lookup takes up to 30s, then a token request of up to 60s is sent twice when the
    // server asks for a DPoP nonce.
    protected function refreshLockSeconds(): int
    {
        return 180;
    }
}
