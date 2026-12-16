<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Auth;
use Inovector\Mixpost\Concerns\ConfirmsPasswords;
use Inovector\Mixpost\Concerns\UsesUserModel;
use Inovector\Mixpost\Rules\CheckUserPasswordRule;

class ConfirmPassword extends FormRequest
{
    use ConfirmsPasswords;
    use UsesUserModel;

    public function rules(): array
    {
        $user = self::getUserClass()::findOrFail(Auth::id());

        return [
            'password' => ['required', new CheckUserPasswordRule($user, 'The password is incorrect.')],
        ];
    }

    public function handle(): void
    {
        $this->confirmPassword();
    }
}
