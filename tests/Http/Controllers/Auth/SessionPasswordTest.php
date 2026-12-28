<?php

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Password;
use Illuminate\Support\Facades\Session;
use Inovector\Mixpost\Models\User;

function signIn(User $user, string $password = 'password'): void
{
    test()->post(route('mixpost.login'), ['email' => $user->email, 'password' => $password])->assertRedirect();

    test()->assertAuthenticatedAs($user);
}

function settingsAsNewRequest()
{
    Auth::forgetGuards();

    return test()->getJson(route('mixpost.settings.index'));
}

beforeEach(function () {
    test()->user = User::factory()->create();
});

it('keeps the session while the password stays the same', function () {
    signIn(test()->user);

    settingsAsNewRequest()->assertOk();
    settingsAsNewRequest()->assertOk();
});

it('ends a session that was never used before the password changed', function () {
    signIn(test()->user);

    test()->user->update(['password' => Hash::make('changed-elsewhere')]);

    settingsAsNewRequest()->assertUnauthorized();
    settingsAsNewRequest()->assertUnauthorized();
});

it('keeps the session that changes the password and ends the others', function () {
    signIn(test()->user);
    $otherSession = Session::all();
    $rememberToken = test()->user->fresh()->remember_token;

    $this->putJson(route('mixpost.profile.updatePassword'), [
        'current_password' => 'password',
        'password' => 'password!!1',
        'password_confirmation' => 'password!!1',
    ])->assertStatus(302);

    expect(test()->user->fresh()->remember_token)->not->toBe($rememberToken);

    settingsAsNewRequest()->assertOk();

    $this->flushSession();
    $this->withSession($otherSession);

    settingsAsNewRequest()->assertUnauthorized();
});

it('follows a session that moves on to another user', function () {
    signIn(test()->user);
    settingsAsNewRequest()->assertOk();

    Auth::login($other = User::factory()->create(['password' => Hash::make('another')]));

    settingsAsNewRequest()->assertOk();
    $this->assertAuthenticatedAs($other);
});

it('does not end sessions opened before this check existed', function () {
    signIn(test()->user);
    Session::forget('mixpost_password_hash');

    settingsAsNewRequest()->assertOk();
    expect(Session::has('mixpost_password_hash'))->toBeTrue();
});

it('ends the open sessions when the password is reset', function () {
    signIn(test()->user);

    $token = Password::createToken(test()->user);
    $session = Session::all();

    Auth::logout();

    $this->post(route('mixpost.password.store'), [
        'token' => $token,
        'email' => test()->user->email,
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertRedirect(route('mixpost.login'));

    $this->flushSession();
    $this->withSession($session);

    settingsAsNewRequest()->assertUnauthorized();
});
