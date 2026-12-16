<?php

namespace Inovector\Mixpost\Http\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Routing\Controller;
use Inovector\Mixpost\Http\Requests\ConfirmPassword;

class ConfirmPasswordController extends Controller
{
    public function __invoke(ConfirmPassword $confirmPassword): RedirectResponse
    {
        $confirmPassword->handle();

        return back();
    }
}
