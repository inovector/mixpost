<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Auth;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Features;
use Inovector\Mixpost\Concerns\UsesUserModel;

class ProfileController extends Controller
{
    use UsesUserModel;

    public function index(): Response
    {
        return Inertia::render('Profile', [
            'isTwoFactorAuthEnabled' => Features::isTwoFactorAuthEnabled(),
            'userHasTwoFactorAuthEnabled' => (bool) self::getUserClass()::find(Auth::id())?->hasTwoFactorAuthEnabled(),
        ]);
    }
}
