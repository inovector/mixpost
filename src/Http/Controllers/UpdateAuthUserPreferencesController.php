<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inovector\Mixpost\Http\Requests\SavePreferences;

class UpdateAuthUserPreferencesController extends Controller
{
    public function __invoke(SavePreferences $savePreferences): RedirectResponse
    {
        $savePreferences->handle();

        return back();
    }
}
