<?php

namespace Inovector\Mixpost\Concerns\OAuth;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Str;

trait UsesOAuthCodeChallenge
{
    protected function getCodeVerifier(): string
    {
        return Str::random(96);
    }

    protected function setCodeVerifierSession(Request $request, string $codeVerifier): void
    {
        $request->session()->put($this->codeVerifierKey(), $codeVerifier);
    }

    protected function getCodeVerifierSession(Request $request): ?string
    {
        return $request->session()->get($this->codeVerifierKey());
    }

    protected function clearCodeVerifierSession(Request $request): void
    {
        $request->session()->forget([
            $this->codeVerifierKey(),
            $this->oauthStateKey(),
        ]);
    }

    // The state ties the callback to the browser that started the authorization.
    protected function makeOAuthState(Request $request): string
    {
        $state = Str::random(40);

        $request->session()->put($this->oauthStateKey(), $state);

        return $state;
    }

    protected function oauthStateIsValid(Request $request): bool
    {
        $expected = $request->session()->get($this->oauthStateKey());

        return is_string($expected) && hash_equals($expected, (string) $request->input('state'));
    }

    private function codeVerifierKey(): string
    {
        return Config::get('mixpost.cache_prefix').'.code_verifier';
    }

    private function oauthStateKey(): string
    {
        return Config::get('mixpost.cache_prefix').'.oauth_state';
    }
}
