<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\Config;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Inovector\Mixpost\Concerns\UsesAuth;
use Inovector\Mixpost\Concerns\UsesUserModel;
use Inovector\Mixpost\Models\Setting;

class InstallationRequest extends FormRequest
{
    use UsesAuth;
    use UsesUserModel;

    public function authorize(): bool
    {
        return ! self::getUserClass()::exists();
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'string', 'email', 'max:255', 'unique:'.self::getUserClass()],
            'password' => ['required', 'confirmed', Password::defaults()],
            'timezone' => ['sometimes', 'nullable', 'timezone'],
        ];
    }

    public function handle(): void
    {
        $user = DB::transaction(function () {
            $user = self::getUserClass()::forceCreate([
                'name' => $this->input('name'),
                'email' => $this->input('email'),
                'password' => Hash::make($this->input('password')),
                'email_verified_at' => now(),
            ]);

            // The first user is the one Mixpost writes to about the system, and works in their own time zone.
            $this->saveSetting('admin_email', $user->email);
            $this->saveSetting('timezone', $this->input('timezone') ?: Config::get('app.timezone'));

            return $user;
        });

        self::getAuthGuard()->login($user, true);
    }

    protected function saveSetting(string $name, mixed $payload): void
    {
        Setting::updateOrCreate(['name' => $name], ['payload' => $payload]);
    }
}
