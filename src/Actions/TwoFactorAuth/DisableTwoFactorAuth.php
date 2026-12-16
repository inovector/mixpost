<?php

namespace Inovector\Mixpost\Actions\TwoFactorAuth;

use Inovector\Mixpost\Models\User;

class DisableTwoFactorAuth
{
    public function __invoke(User $user): void
    {
        $user->twoFactorAuth()->delete();

        $user->unsetRelation('twoFactorAuth');
    }
}
