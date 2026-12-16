<?php

namespace Inovector\Mixpost\SocialProviders\Twitter;

use Carbon\FactoryImmutable;
use GuzzleHttp\Client;
use GuzzleHttp\Psr7\HttpFactory;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Inovector\Mixpost\Abstracts\SocialProvider;
use Inovector\Mixpost\Concerns\OAuth\RefreshesAccessToken;
use Inovector\Mixpost\Http\Resources\AccountResource;
use Inovector\Mixpost\Services\TwitterService;
use Inovector\Mixpost\SocialProviders\Twitter\Concerns\ManagesOAuth;
use Inovector\Mixpost\SocialProviders\Twitter\Concerns\ManagesRateLimit;
use Inovector\Mixpost\SocialProviders\Twitter\Concerns\ManagesResources;
use Inovector\Mixpost\Support\SocialProviderPostConfigs;
use Inovector\Mixpost\Util;
use Inovector\XOAuth\ClientOptions;
use Inovector\XOAuth\XOAuth;

class TwitterProvider extends SocialProvider
{
    use ManagesOAuth;
    use ManagesRateLimit;
    use ManagesResources;
    use RefreshesAccessToken;

    public array $callbackResponseKeys = ['code'];

    protected XOAuth $client;

    public function __construct(Request $request, string $clientId, string $clientSecret, string $redirectUrl, array $values = [])
    {
        $factory = new HttpFactory;

        // Built on Laravel's handler stack so Http::fake() and request recording reach the X calls.
        $this->client = new XOAuth(
            clientId: $clientId ?: null,
            clientSecret: $clientSecret ?: null,
            options: new ClientOptions(throwOnError: false, clock: FactoryImmutable::getDefaultInstance()),
            httpClient: new Client([
                'handler' => Http::buildHandlerStack(),
                'connect_timeout' => 10,
                'timeout' => 60,
            ]),
            requestFactory: $factory,
            streamFactory: $factory,
        );

        parent::__construct($request, $clientId, $clientSecret, $redirectUrl, $values);
    }

    protected function api(): XOAuth
    {
        return $this->client->withToken($this->getAccessToken()['access_token']);
    }

    public static function name(): string
    {
        return 'X';
    }

    public static function service(): string
    {
        return TwitterService::class;
    }

    public function getTier(): string
    {
        return self::service()::getConfiguration('tier');
    }

    public static function postConfigs(): SocialProviderPostConfigs
    {
        return SocialProviderPostConfigs::make()
            ->simultaneousPosting(Util::config('social_provider_options.twitter.simultaneous_posting_on_multiple_accounts'))
            ->minTextChar(1)
            ->maxTextChar(Util::config('social_provider_options.twitter.post_character_limit'))
            ->minPhotos(1)
            ->minVideos(1)
            ->minGifs(1)
            ->maxPhotos(Util::config('social_provider_options.twitter.media_limit.photos'))
            ->maxVideos(Util::config('social_provider_options.twitter.media_limit.videos'))
            ->maxGifs(Util::config('social_provider_options.twitter.media_limit.gifs'))
            ->allowMixingMediaTypes(Util::config('social_provider_options.twitter.allow_mixing'));
    }

    public static function externalPostUrl(AccountResource $accountResource): string
    {
        return "https://twitter.com/$accountResource->username/status/{$accountResource->pivot->provider_post_id}";
    }

    public static function externalAccountUrl(AccountResource $accountResource): string
    {
        return "https://x.com/$accountResource->username";
    }
}
