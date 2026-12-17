<?php

namespace Inovector\Mixpost;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Abstracts\SocialProviderManager as SocialProviderManagerAbstract;
use Inovector\Mixpost\Facades\ServiceManager;
use Inovector\Mixpost\SocialProviders\Bluesky\BlueskyProvider;
use Inovector\Mixpost\SocialProviders\Mastodon\MastodonProvider;
use Inovector\Mixpost\SocialProviders\Meta\FacebookPageProvider;
use Inovector\Mixpost\SocialProviders\Pixelfed\PixelfedProvider;
use Inovector\Mixpost\SocialProviders\Twitter\TwitterProvider;

class SocialProviderManager extends SocialProviderManagerAbstract
{
    protected array $providers = [];

    public function providers(): array
    {
        if (! empty($this->providers)) {
            return $this->providers;
        }

        return $this->providers = [
            'twitter' => TwitterProvider::class,
            'facebook_page' => FacebookPageProvider::class,
            'mastodon' => MastodonProvider::class,
            'pixelfed' => PixelfedProvider::class,
            'bluesky' => BlueskyProvider::class,
        ];
    }

    protected function connectTwitterProvider()
    {
        $config = ServiceManager::get('twitter', 'configuration');

        $config['redirect'] = route('mixpost.callbackSocialProvider', ['provider' => 'twitter']);

        return $this->buildConnectionProvider(TwitterProvider::class, $config);
    }

    protected function connectFacebookPageProvider()
    {
        $config = ServiceManager::get('facebook', 'configuration');

        $config['redirect'] = route('mixpost.callbackSocialProvider', ['provider' => 'facebook_page']);

        return $this->buildConnectionProvider(FacebookPageProvider::class, $config);
    }

    protected function connectMastodonProvider()
    {
        return $this->connectServerProvider('mastodon', MastodonProvider::class);
    }

    protected function connectPixelfedProvider()
    {
        return $this->connectServerProvider('pixelfed', PixelfedProvider::class);
    }

    /**
     * Bluesky needs no app: its client id is the URL of the client metadata this Mixpost serves.
     */
    protected function connectBlueskyProvider()
    {
        $request = $this->container->request;
        $sessionServerKey = "{$this->config->get('mixpost.cache_prefix')}.bluesky_server";

        $server = $this->values['data']['server'] ?? BlueskyProvider::DEFAULT_SERVER;

        if ($request->route() && $request->route()->getName() === 'mixpost.accounts.add') {
            $input = Validator::make($request->only(['service', 'server']), [
                'service' => ['required', 'string', Rule::in(['bluesky', 'custom'])],
                'server' => ['exclude_unless:service,custom', 'required', 'string', 'max:255', 'url:https'],
            ], [
                'server.url' => 'Enter the server address starting with https://',
            ])->validate();

            $server = $input['service'] === 'custom' ? rtrim($input['server'], '/') : BlueskyProvider::DEFAULT_SERVER;

            $request->session()->put($sessionServerKey, $server); // We'll need it in the callback
        } elseif ($request->route() && $request->route()->getName() === 'mixpost.callbackSocialProvider') {
            $server = $request->session()->pull($sessionServerKey, BlueskyProvider::DEFAULT_SERVER);
        }

        return $this->buildConnectionProvider(BlueskyProvider::class, [
            'client_id' => route('mixpost.blueskyOauth.clientMeta'),
            'client_secret' => '',
            'redirect' => route('mixpost.callbackSocialProvider', ['provider' => 'bluesky']),
            'values' => array_replace_recursive($this->values ?? [], [
                'data' => ['server' => $server],
            ]),
        ]);
    }

    /**
     * Mastodon and Pixelfed run on many servers, each with an application of its own.
     */
    protected function connectServerProvider(string $provider, string $providerClass)
    {
        $request = $this->container->request;
        $sessionServerKey = "{$this->config->get('mixpost.cache_prefix')}.{$provider}_server";

        if ($request->route() && $request->route()->getName() === 'mixpost.accounts.add') {
            $serverName = $this->container->request->input('server');
            $request->session()->put($sessionServerKey, $serverName); // We keep the server name in the session. We'll need it in the callback
        } elseif ($request->route() && $request->route()->getName() === 'mixpost.callbackSocialProvider') {
            $serverName = $request->session()->get($sessionServerKey);
        } else {
            $serverName = $this->values['data']['server']; // Get the server value that have been set on SocialProviderManager::connect($provider, array $values = [])
        }

        $config = ServiceManager::get("$provider.$serverName", 'configuration');

        // The app on the server is registered when the account is first connected. Without it the
        // authorization cannot start, so the user is sent back to connect the account again.
        if (empty($config['client_id']) && $request->route()?->getName() === 'mixpost.accounts.add') {
            throw ValidationException::withMessages([
                'server' => 'Mixpost has no app on this server yet. Use Connect account to add the account again.',
            ]);
        }

        $config['redirect'] = route('mixpost.callbackSocialProvider', ['provider' => $provider]);
        $config['values'] = array_replace_recursive($this->values ?? [], [
            'data' => ['server' => $serverName],
        ]);

        return $this->buildConnectionProvider($providerClass, $config);
    }
}
