<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Inovector\Mixpost\Actions\TwoFactorAuth\ConfirmTwoFactorAuth;
use Inovector\Mixpost\Actions\TwoFactorAuth\DisableTwoFactorAuth;
use Inovector\Mixpost\Actions\TwoFactorAuth\EnableTwoFactorAuth;
use Inovector\Mixpost\Actions\TwoFactorAuth\RegenerateTwoFactorAuthRecoveryCodes;
use Inovector\Mixpost\Concerns\UsesUserModel;
use Inovector\Mixpost\Models\User;

class TwoFactorAuthController extends Controller
{
    use UsesUserModel;

    public function enable(EnableTwoFactorAuth $enable): JsonResponse
    {
        $user = $this->user();

        abort_if($user->hasTwoFactorAuthEnabled(), 403);

        $enable($user);

        return response()->json([
            'svg' => $user->twoFactorQrCodeSvg(),
            'secret_key' => $user->twoFactorAuthSecretKey(),
        ]);
    }

    public function confirm(Request $request, ConfirmTwoFactorAuth $confirm): JsonResponse
    {
        $user = $this->user();

        abort_if($user->hasTwoFactorAuthEnabled(), 403);

        $confirm($user, $request->input('code'));

        return response()->json([
            'recovery_codes' => $user->twoFactorRecoveryCodes(),
        ]);
    }

    public function showRecoveryCodes(): JsonResponse
    {
        $user = $this->user();

        abort_unless($user->hasTwoFactorAuthEnabled(), 403);

        return response()->json([
            'recovery_codes' => $user->twoFactorRecoveryCodes(),
        ]);
    }

    public function regenerateRecoveryCodes(RegenerateTwoFactorAuthRecoveryCodes $regenerate): JsonResponse
    {
        $user = $this->user();

        abort_unless($user->hasTwoFactorAuthEnabled(), 403);

        $regenerate($user);

        return response()->json([
            'recovery_codes' => $user->fresh()->twoFactorRecoveryCodes(),
        ]);
    }

    public function disable(DisableTwoFactorAuth $disable): Response
    {
        $disable($this->user());

        return response()->noContent();
    }

    protected function user(): User
    {
        return self::getUserClass()::findOrFail(Auth::id());
    }
}
