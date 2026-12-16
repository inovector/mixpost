<?php

use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Models\User;

function loginUser(): User
{
    return User::factory()->create([
        'email' => 'jane@example.com',
        'password' => Hash::make('secret-password'),
    ]);
}

it('sends guests to the login page', function () {
    loginUser();

    $this->get(route('mixpost.dashboard'))->assertRedirect(route('mixpost.login'));
});

it('shows the login page', function () {
    loginUser();

    $this->get(route('mixpost.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Login')
            ->where('isForgotPasswordEnabled', true)
        );
});

it('sends to the installation when there are no users', function () {
    $this->get(route('mixpost.login'))->assertRedirect(route('mixpost.installation'));
});

it('logs a user in', function () {
    $user = loginUser();

    $this->post(route('mixpost.login'), [
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])->assertRedirect(route('mixpost.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('returns to the page the user asked for after logging in', function () {
    loginUser();

    $this->get(route('mixpost.posts.index'));

    $this->post(route('mixpost.login'), [
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])->assertRedirect(route('mixpost.posts.index'));
});

it('rejects a wrong password', function () {
    loginUser();

    $this->post(route('mixpost.login'), [
        'email' => 'jane@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
});

it('throttles repeated failed logins', function () {
    loginUser();

    foreach (range(1, 5) as $attempt) {
        $this->post(route('mixpost.login'), ['email' => 'jane@example.com', 'password' => 'wrong-password']);
    }

    // Even the right password is turned away until the lockout ends.
    $this->post(route('mixpost.login'), [
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])->assertSessionHasErrors('email');

    expect(session('errors')->first('email'))->toStartWith('Too many login attempts.');

    $this->assertGuest();
});

it('sends a signed-in user away from the login page', function () {
    $this->actingAs(loginUser());

    $this->get(route('mixpost.login'))->assertRedirect(route('mixpost.dashboard'));
});

it('logs a user out', function () {
    $this->actingAs(loginUser());

    $this->post(route('mixpost.logout'))->assertRedirect(route('mixpost.login'));

    $this->assertGuest();
});
