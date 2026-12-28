<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Inovector\Mixpost\Concerns\UsesAuth;
use Inovector\Mixpost\Concerns\UsesUserModel;
use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\Rules\CheckUserPasswordRule;

class UpdateAuthUser extends FormRequest
{
    use UsesAuth;
    use UsesUserModel;

    protected User $user;

    public function rules(): array
    {
        $this->user = self::getUserClass()::findOrFail(self::getAuthGuard()->id());

        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', Rule::unique(app(self::getUserClass())->getTable())->ignore($this->user->id)],
            'current_password' => $this->changesEmail()
                ? ['required', 'string', new CheckUserPasswordRule($this->user, 'The current password is incorrect.')]
                : ['nullable'],
        ];
    }

    // The password reset link goes to this email, so an open session alone must not be enough to
    // change it.
    protected function changesEmail(): bool
    {
        return $this->input('email') !== $this->user->email;
    }

    public function handle(): void
    {
        $this->user->update([
            'name' => $this->input('name'),
            'email' => $this->input('email'),
        ]);
    }
}
