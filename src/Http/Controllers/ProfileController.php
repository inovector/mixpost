<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Features;
use Inovector\Mixpost\Concerns\UsesUserModel;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Support\TimezoneList;

class ProfileController extends Controller
{
    use UsesUserModel;

    public function index(): Response
    {
        return Inertia::render('Profile', [
            'settings' => [
                'timezone' => Settings::get('timezone'),
                'time_format' => Settings::get('time_format'),
                'week_starts_on' => Settings::get('week_starts_on'),
                'appearance' => Settings::get('appearance'),
            ],
            'timezoneList' => (new TimezoneList)->splitGroup()->list(),
            'isTwoFactorAuthEnabled' => Features::isTwoFactorAuthEnabled(),
            'userHasTwoFactorAuthEnabled' => (bool) self::getUserClass()::find(Auth::id())?->hasTwoFactorAuthEnabled(),
        ]);
    }
}
