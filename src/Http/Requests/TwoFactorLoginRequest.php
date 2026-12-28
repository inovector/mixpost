<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;
use Inovector\Mixpost\Concerns\UsesUserModel;
use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\TwoFactorAuthProvider;

class TwoFactorLoginRequest extends FormRequest
{
    use UsesUserModel;

    protected const MAX_ATTEMPTS = 5;

    protected const DECAY_SECONDS = 300;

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

        if ($this->session()->get('login.expires_at', 0) <= Carbon::now('UTC')->getTimestamp()) {
            return null;
        }

        $id = $this->session()->get('login.id');

        return $this->challengedUser = $id ? self::getUserClass()::find($id) : null;
    }

    // Counted per user and before the code is checked, so neither a new session, another address nor
    // parallel requests give more guesses.
    public function ensureIsNotThrottled(): void
    {
        if (RateLimiter::hit($this->throttleKey(), self::DECAY_SECONDS) <= self::MAX_ATTEMPTS) {
            return;
        }

        $seconds = RateLimiter::availableIn($this->throttleKey());

        throw ValidationException::withMessages([
            $this->codeField() => [trans('auth.throttle', ['seconds' => $seconds, 'minutes' => ceil($seconds / 60)])],
        ]);
    }

    public function clearAttempts(): void
    {
        RateLimiter::clear($this->throttleKey());
    }

    public function codeField(): string
    {
        return $this->filled('recovery_code') ? 'recovery_code' : 'code';
    }

    protected function throttleKey(): string
    {
        return 'mixpost-two-factor-login:'.$this->challengedUser()->getKey();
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
        $this->session()->forget(['login.id', 'login.remember', 'login.expires_at']);
    }
}
