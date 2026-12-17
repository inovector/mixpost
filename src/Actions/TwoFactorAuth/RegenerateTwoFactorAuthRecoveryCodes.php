<?php

namespace Inovector\Mixpost\Actions\TwoFactorAuth;

use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\Support\RecoveryCode;

class RegenerateTwoFactorAuthRecoveryCodes
{
    public function __invoke(User $user): void
    {
        $user->twoFactorAuth->update([
            'recovery_codes' => RecoveryCode::generateMany(),
        ]);
    }
}
