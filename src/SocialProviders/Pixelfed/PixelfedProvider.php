<?php

namespace Inovector\Mixpost\SocialProviders\Pixelfed;

use Illuminate\Http\Request;
use Inovector\Mixpost\Abstracts\SocialProvider;
use Inovector\Mixpost\Http\Resources\AccountResource;
use Inovector\Mixpost\SocialProviders\Pixelfed\Concerns\ManagesOAuth;
use Inovector\Mixpost\SocialProviders\Pixelfed\Concerns\ManagesResources;
use Inovector\Mixpost\SocialProviders\Pixelfed\Concerns\UsesResponseBuilder;
use Inovector\Mixpost\Support\SocialProviderPostConfigs;
use Inovector\Mixpost\Util;

class PixelfedProvider extends SocialProvider
{
    use ManagesOAuth;
    use ManagesResources;
    use UsesResponseBuilder;

    public array $callbackResponseKeys = ['code'];

    protected string $apiVersion = 'v1';

    protected string $serverUrl;

    public function __construct(Request $request, string $clientId, string $clientSecret, string $redirectUrl, array $values = [])
    {
        $this->serverUrl = "https://{$values['data']['server']}";

        parent::__construct($request, $clientId, $clientSecret, $redirectUrl, $values);
    }

    public static function service(): string
    {
        return 'pixelfed';
    }

    /**
     * Each server sets its own limits. They are read from the server when the account is connected.
     */
    public static function postConfigs(array $accountData = []): SocialProviderPostConfigs
    {
        $maxChars = $accountData['max_chars'] ?? Util::config('social_provider_options.pixelfed.post_character_limit', 2000);
        $maxMedia = $accountData['max_media_count'] ?? Util::config('social_provider_options.pixelfed.media_limit', 20);

        // Every Pixelfed post is a photo or a video, so media is required and the text is optional.
        return SocialProviderPostConfigs::make()
            ->simultaneousPosting(Util::config('social_provider_options.pixelfed.simultaneous_posting_on_multiple_accounts', true))
            ->minTextChar(0)
            ->maxTextChar($maxChars)
            ->minPhotos(1)
            ->minVideos(1)
            ->minGifs(1)
            ->maxPhotos($maxMedia)
            ->maxVideos($maxMedia)
            ->maxGifs($maxMedia)
            ->allowMixingMediaTypes(Util::config('social_provider_options.pixelfed.allow_mixing', true))
            ->mediaTextRequirementOperator('and');
    }

    public static function externalPostUrl(AccountResource $accountResource): string
    {
        $server = $accountResource->data['server'] ?? 'undefined';

        return "https://$server/p/$accountResource->username/{$accountResource->pivot->provider_post_id}";
    }

    public static function externalAccountUrl(AccountResource $accountResource): string
    {
        $server = $accountResource->data['server'] ?? null;

        return $server ? "https://$server/$accountResource->username" : '';
    }
}
