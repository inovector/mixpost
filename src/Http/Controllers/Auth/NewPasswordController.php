<?php

namespace Inovector\Mixpost\Http\Controllers\Auth;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Password;
use Inertia\Inertia;
use Inertia\Response;
use Inovector\Mixpost\Http\Requests\ResetPassword;

class NewPasswordController extends Controller
{
    public function create(Request $request): Response
    {
        return Inertia::render('Auth/ResetPassword', [
            'token' => $request->route('token'),
            'email' => (string) $request->query('email', ''),
        ]);
    }

    public function store(ResetPassword $resetPassword): RedirectResponse
    {
        $status = $resetPassword->handle();

        // Telling an unknown email apart from a wrong token would reveal who has an account.
        if ($status === Password::INVALID_USER) {
            $status = Password::INVALID_TOKEN;
        }

        return $status === Password::PASSWORD_RESET
            ? redirect()->route('mixpost.login')->with('success', __($status))
            : back()->withErrors(['email' => __($status)]);
    }
}
