<?php

namespace Inovector\Mixpost\SocialProviders\Bluesky\Crypt;

use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Proofs that bind the OAuth tokens to a key of the account's own.
 *
 * @see https://datatracker.ietf.org/doc/html/rfc9449
 */
final class DPoP
{
    public const AUTH_NONCE = 'dpop_auth_nonce';

    public const API_NONCE = 'dpop_api_nonce';

    private const TYP = 'dpop+jwt';

    public static function generate(): string
    {
        return PrivateKey::create()->privateB64();
    }

    public static function authProof(PrivateKey $key, string $url, ?string $nonce = '', string $method = 'POST'): string
    {
        return JsonWebToken::encode(self::head($key), [
            'nonce' => $nonce,
            'htm' => $method,
            'htu' => $url,
            'jti' => Str::random(64),
            'iat' => Carbon::now()->timestamp,
            'exp' => Carbon::now()->addSeconds(600)->timestamp,
        ], $key);
    }

    public static function apiProof(PrivateKey $key, string $iss, string $url, string $token, ?string $nonce = '', string $method = 'POST'): string
    {
        return JsonWebToken::encode(self::head($key), [
            'nonce' => $nonce,
            'iss' => $iss,
            'htu' => $url,
            'htm' => $method,
            'jti' => Str::random(64),
            'iat' => Carbon::now()->timestamp,
            'exp' => Carbon::now()->addSeconds(600)->timestamp,
            'ath' => Base64Url::encode(hash('sha256', $token, true)),
        ], $key);
    }

    private static function head(PrivateKey $key): array
    {
        return [
            'typ' => self::TYP,
            'alg' => PrivateKey::ALG,
            'jwk' => $key->publicJwk(),
        ];
    }
}
