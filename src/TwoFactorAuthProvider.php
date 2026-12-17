<?php

namespace Inovector\Mixpost;

use Illuminate\Contracts\Cache\Repository;
use PragmaRX\Google2FA\Google2FA;

class TwoFactorAuthProvider
{
    public function __construct(public readonly Google2FA $engine, public readonly Repository $cache) {}

    public function generateSecretKey(): string
    {
        return $this->engine->generateSecretKey();
    }

    public function qrCodeUrl(string $name, string $email, string $secret): string
    {
        return $this->engine->getQRCodeUrl($name, $email, $secret);
    }

    /**
     * A code is accepted once: the time step it was used in is remembered, so the same code
     * cannot be replayed while it is still valid.
     */
    public function verify(string $secret, string $code): bool
    {
        $key = 'mixpost.2fa_codes.'.md5($code);

        $timestamp = $this->engine->verifyKeyNewer($secret, $code, $this->cache->get($key));

        if ($timestamp === false) {
            return false;
        }

        if ($timestamp === true) {
            $timestamp = $this->engine->getTimestamp();
        }

        $this->cache->put($key, $timestamp, ($this->engine->getWindow() ?: 1) * 60);

        return true;
    }
}
