<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Password;
use Inovector\Mixpost\Concerns\UsesPasswordBroker;

class SendPasswordResetLink extends FormRequest
{
    use UsesPasswordBroker;

    public function rules(): array
    {
        return [
            'email' => ['required', 'email'],
        ];
    }

    public function handle(): string
    {
        return $this->withMixpostUsers(fn () => Password::sendResetLink($this->only('email')));
    }
}
