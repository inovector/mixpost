<?php

namespace Inovector\Mixpost\SocialProviders\Bluesky\Crypt;

use Inovector\Mixpost\Facades\ServiceManager;
use InvalidArgumentException;
use OpenSSLAsymmetricKey;
use RuntimeException;

/**
 * An ES256 (P-256) key, kept as a base64url-encoded PKCS#8 PEM.
 */
final class PrivateKey
{
    public const ALG = 'ES256';

    public const KID = 'illuminate';

    private const CURVE = 'prime256v1';

    private const COORDINATE_LENGTH = 32;

    private function __construct(private readonly OpenSSLAsymmetricKey $key) {}

    public static function create(): self
    {
        $key = openssl_pkey_new([
            'private_key_type' => OPENSSL_KEYTYPE_EC,
            'curve_name' => self::CURVE,
        ]);

        if (! $key) {
            throw new RuntimeException('OpenSSL could not create an EC key.');
        }

        return new self($key);
    }

    /**
     * Loads the given key, or the one saved in the Bluesky service.
     */
    public static function load(?string $key = null): self
    {
        if (empty($key)) {
            $key = ServiceManager::get('bluesky', 'configuration.private_key');
        }

        if (empty($key)) {
            throw new InvalidArgumentException('Private key not configured');
        }

        $privateKey = openssl_pkey_get_private(Base64Url::decode($key));

        if (! $privateKey || (openssl_pkey_get_details($privateKey)['ec']['curve_name'] ?? null) !== self::CURVE) {
            throw new InvalidArgumentException('The private key is not a valid P-256 key.');
        }

        return new self($privateKey);
    }

    public function privatePEM(): string
    {
        openssl_pkey_export($this->key, $pem);

        return $pem;
    }

    public function privateB64(): string
    {
        return Base64Url::encode($this->privatePEM());
    }

    /**
     * The public half, as a JSON Web Key.
     */
    public function publicJwk(): array
    {
        $ec = openssl_pkey_get_details($this->key)['ec'];

        return [
            'kty' => 'EC',
            'crv' => 'P-256',
            'x' => Base64Url::encode(str_pad($ec['x'], self::COORDINATE_LENGTH, "\0", STR_PAD_LEFT)),
            'y' => Base64Url::encode(str_pad($ec['y'], self::COORDINATE_LENGTH, "\0", STR_PAD_LEFT)),
            'kid' => self::KID,
            'alg' => self::ALG,
            'use' => 'sig',
        ];
    }

    /**
     * A JWS signature: the raw R and S values, not the DER sequence OpenSSL returns.
     */
    public function sign(string $data): string
    {
        if (! openssl_sign($data, $der, $this->key, OPENSSL_ALGO_SHA256)) {
            throw new RuntimeException('OpenSSL could not sign the data.');
        }

        return self::derToRaw($der);
    }

    private static function derToRaw(string $der): string
    {
        $offset = 2; // SEQUENCE tag and length: an ES256 signature is shorter than 128 bytes.

        $raw = '';

        foreach ([1, 2] as $_) {
            $length = ord($der[$offset + 1]);
            $integer = substr($der, $offset + 2, $length);
            $offset += 2 + $length;

            $raw .= str_pad(ltrim($integer, "\0"), self::COORDINATE_LENGTH, "\0", STR_PAD_LEFT);
        }

        return $raw;
    }
}
