<?php

namespace Inovector\Mixpost\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Arr;
use Inovector\Mixpost\Facades\Settings as SettingsFacade;
use Inovector\Mixpost\Models\Setting as SettingModel;

/*
 * Saves the settings one form owns and leaves the others alone: the admin console and the profile
 * page each save their own part of the same settings.
 */
class SaveSettings extends FormRequest
{
    /** @var string[] */
    protected array $settings = ['admin_email'];

    public function rules(): array
    {
        return Arr::only(SettingsFacade::rules(), $this->settings);
    }

    public function handle(): void
    {
        $schema = Arr::only(SettingsFacade::form(), $this->settings);

        foreach ($schema as $name => $defaultPayload) {
            $payload = $this->input($name, $defaultPayload);

            SettingModel::updateOrCreate(['name' => $name], ['payload' => $payload]);

            SettingsFacade::put($name, $payload);
        }
    }
}
