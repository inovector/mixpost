<?php

namespace Inovector\Mixpost\Services;

use Illuminate\Validation\Rule;
use Inovector\Mixpost\Abstracts\Service;
use Inovector\Mixpost\Enums\ServiceGroup;

class TwitterService extends Service
{
    public static array $exposedFormAttributes = ['tier'];

    public static function group(): ServiceGroup
    {
        return ServiceGroup::SOCIAL;
    }

    public static function form(): array
    {
        return [
            'client_id' => '',
            'client_secret' => '',
            'tier' => 'pay_as_you_go',
        ];
    }

    public static function formRules(): array
    {
        return [
            'client_id' => ['required'],
            'client_secret' => ['required'],
            'tier' => ['required', Rule::in(['free', 'basic', 'pay_as_you_go'])],
        ];
    }

    public static function formMessages(): array
    {
        return [
            'client_id' => 'The Client ID is required.',
            'client_secret' => 'The Client Secret is required.',
            'tier' => 'Tier is invalid.',
        ];
    }
}
