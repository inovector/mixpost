<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Config;
use Inovector\Mixpost\SocialProviders\Bluesky\BlueskyProvider;
use Inovector\Mixpost\SocialProviders\Bluesky\Crypt\PrivateKey;

/**
 * Bluesky reads the client metadata from its URL, which is also the client id.
 *
 * @see https://docs.bsky.app/docs/advanced-guides/oauth-client#client-and-server-metadata
 */
class BlueskyOauthMetaController extends Controller
{
    public function clientMeta(): JsonResponse
    {
        return response()->json([
            'scope' => implode(' ', BlueskyProvider::$scopes),

            'application_type' => 'web',
            'grant_types' => ['authorization_code', 'refresh_token'],
            'response_types' => ['code'],
            'token_endpoint_auth_method' => 'private_key_jwt',
            'token_endpoint_auth_signing_alg' => PrivateKey::ALG,

            'client_id' => route('mixpost.blueskyOauth.clientMeta'),
            'jwks_uri' => route('mixpost.blueskyOauth.jwks'),
            'redirect_uris' => [route('mixpost.callbackSocialProvider', ['provider' => 'bluesky'])],

            'dpop_bound_access_tokens' => true,

            'client_name' => Config::get('app.name'),
            'client_uri' => Config::get('app.url'),
        ]);
    }

    public function jwks(): JsonResponse
    {
        return response()->json([
            'keys' => [PrivateKey::load()->publicJwk()],
        ]);
    }
}
