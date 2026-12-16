<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Inovector\Mixpost\Concerns\UsesUserModel;
use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\TwoFactorAuthProvider;

class TwoFactorLoginRequest extends FormRequest
{
    use UsesUserModel;

    protected ?User $challengedUser = null;

    public function rules(): array
    {
        return [
            'code' => ['nullable', 'string'],
            'recovery_code' => ['nullable', 'string'],
        ];
    }

    // The user whose password was accepted on the login form, waiting for their code.
    public function challengedUser(): ?User
    {
        if ($this->challengedUser) {
            return $this->challengedUser;
        }

        $id = $this->session()->get('login.id');

        return $this->challengedUser = $id ? self::getUserClass()::find($id) : null;
    }

    public function hasValidCode(): bool
    {
        return $this->input('code') && app(TwoFactorAuthProvider::class)->verify(
            $this->challengedUser()->twoFactorAuthSecretKey(), (string) $this->input('code')
        );
    }

    public function validRecoveryCode(): ?string
    {
        if (! $this->input('recovery_code')) {
            return null;
        }

        return collect($this->challengedUser()->twoFactorRecoveryCodes())
            ->first(fn ($code) => hash_equals($code, (string) $this->input('recovery_code')));
    }

    public function remember(): bool
    {
        return (bool) $this->session()->get('login.remember', false);
    }

    public function clearChallenge(): void
    {
        $this->session()->forget(['login.id', 'login.remember']);
    }
}
