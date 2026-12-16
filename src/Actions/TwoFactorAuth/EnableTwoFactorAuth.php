<?php

namespace Inovector\Mixpost\Actions\TwoFactorAuth;

use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\Support\RecoveryCode;
use Inovector\Mixpost\TwoFactorAuthProvider;

class EnableTwoFactorAuth
{
    public function __construct(private readonly TwoFactorAuthProvider $provider) {}

    // Starts the setup with a new secret; two-factor authentication is on only once a code from it is confirmed.
    public function __invoke(User $user): void
    {
        $user->twoFactorAuth()->updateOrCreate([], [
            'secret_key' => $this->provider->generateSecretKey(),
            'recovery_codes' => RecoveryCode::generateMany(),
            'confirmed_at' => null,
        ]);

        $user->unsetRelation('twoFactorAuth');
    }
}
