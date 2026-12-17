<?php

namespace Inovector\Mixpost\SocialProviders\Bluesky\Crypt;

final class JsonWebToken
{
    public static function encode(array $head, array $payload, PrivateKey $key): string
    {
        $head = array_merge(['typ' => 'JWT', 'alg' => PrivateKey::ALG], $head);

        $input = self::segment($head).'.'.self::segment($payload);

        return $input.'.'.Base64Url::encode($key->sign($input));
    }

    private static function segment(array $data): string
    {
        return Base64Url::encode(json_encode($data, JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR));
    }
}
