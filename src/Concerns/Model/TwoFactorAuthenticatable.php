<?php

namespace Inovector\Mixpost\Concerns\Model;

use BaconQrCode\Renderer\Color\Rgb;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\Fill;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Facades\Config;
use Inovector\Mixpost\Models\UserTwoFactorAuth;
use Inovector\Mixpost\Support\RecoveryCode;
use Inovector\Mixpost\TwoFactorAuthProvider;

trait TwoFactorAuthenticatable
{
    public function twoFactorAuth(): HasOne
    {
        return $this->hasOne(UserTwoFactorAuth::class, 'user_id');
    }

    public function hasTwoFactorAuthEnabled(): bool
    {
        return (bool) $this->twoFactorAuth?->confirmed_at;
    }

    public function twoFactorAuthSecretKey(): ?string
    {
        return $this->twoFactorAuth?->secret_key;
    }

    public function twoFactorRecoveryCodes(): array
    {
        return $this->twoFactorAuth?->recovery_codes?->toArray() ?? [];
    }

    // A recovery code works once: it is swapped for a new one as soon as it is used.
    public function twoFactorReplaceRecoveryCode(string $code): void
    {
        $this->twoFactorAuth->update([
            'recovery_codes' => str_replace($code, RecoveryCode::generate(), $this->twoFactorRecoveryCodes()),
        ]);
    }

    public function twoFactorQrCodeSvg(): string
    {
        $svg = (new Writer(
            new ImageRenderer(
                new RendererStyle(192, 0, null, null, Fill::uniformColor(new Rgb(255, 255, 255), new Rgb(45, 55, 72))),
                new SvgImageBackEnd
            )
        ))->writeString($this->twoFactorQrCodeUrl());

        // Without the XML declaration, so it can be placed in the page as it is.
        return trim(substr($svg, strpos($svg, "\n") + 1));
    }

    public function twoFactorQrCodeUrl(): string
    {
        return app(TwoFactorAuthProvider::class)->qrCodeUrl(
            Config::get('app.name'),
            $this->email,
            $this->twoFactorAuthSecretKey()
        );
    }
}
