<?php

namespace Inovector\Mixpost\Http\Requests;

class SavePreferences extends SaveSettings
{
    /** @var string[] */
    protected array $settings = ['timezone', 'time_format', 'week_starts_on', 'appearance'];
}
