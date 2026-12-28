<?php

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Notification;
use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\Notifications\ResetPassword;

it('emails a password reset link', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'jane@example.com']);

    $this->post(route('mixpost.password.email'), ['email' => 'jane@example.com'])->assertRedirect();

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use ($user) {
        $url = $notification->toMail($user)->actionUrl;

        return str_contains($url, route('mixpost.password.reset', ['token' => $notification->token], false))
            && str_contains($url, 'email=jane%40example.com');
    });
});

it('answers the same for an unknown email', function () {
    Notification::fake();

    User::factory()->create(['email' => 'jane@example.com']);

    $this->post(route('mixpost.password.email'), ['email' => 'nobody@example.com'])
        ->assertRedirect()
        ->assertSessionHasNoErrors();

    Notification::assertNothingSent();
});

it('resets the password with the emailed token', function () {
    Notification::fake();

    $user = User::factory()->create(['email' => 'jane@example.com']);

    $this->post(route('mixpost.password.email'), ['email' => 'jane@example.com']);

    $token = null;

    Notification::assertSentTo($user, ResetPassword::class, function (ResetPassword $notification) use (&$token) {
        $token = $notification->token;

        return true;
    });

    $this->get(route('mixpost.password.reset', ['token' => $token, 'email' => 'jane@example.com']))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/ResetPassword')
            ->where('token', $token)
            ->where('email', 'jane@example.com')
        );

    $this->post(route('mixpost.password.store'), [
        'token' => $token,
        'email' => 'jane@example.com',
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertRedirect(route('mixpost.login'));

    expect(Hash::check('new-secret-password', $user->fresh()->password))->toBeTrue();
});

it('rejects an invalid reset token', function () {
    $user = User::factory()->create(['email' => 'jane@example.com', 'password' => Hash::make('old-password')]);

    $this->post(route('mixpost.password.store'), [
        'token' => 'invalid-token',
        'email' => 'jane@example.com',
        'password' => 'new-secret-password',
        'password_confirmation' => 'new-secret-password',
    ])->assertSessionHasErrors('email');

    expect(Hash::check('old-password', $user->fresh()->password))->toBeTrue();
});

it('answers the same for an unknown email as for a wrong token', function () {
    User::factory()->create(['email' => 'jane@example.com']);

    foreach (['jane@example.com', 'nobody@example.com'] as $email) {
        $this->post(route('mixpost.password.store'), [
            'token' => 'invalid-token',
            'email' => $email,
            'password' => 'new-secret-password',
            'password_confirmation' => 'new-secret-password',
        ])->assertSessionHasErrors(['email' => __('passwords.token')]);
    }
});

it('links to the address of the app, not to the host of the request', function () {
    Notification::fake();
    config()->set('app.url', 'https://app.test');

    $user = User::factory()->create(['email' => 'jane@example.com']);

    $this->post('http://evil.test'.route('mixpost.password.email', [], false), ['email' => 'jane@example.com']);

    Notification::assertSentTo($user, ResetPassword::class, fn (ResetPassword $notification) => str_starts_with($notification->toMail($user)->actionUrl, 'https://app.test/'));
});

it('limits the password reset requests', function (string $route) {
    foreach (range(1, 10) as $i) {
        $this->post(route($route))->assertSessionHasErrors('email');
    }

    $this->post(route($route))->assertTooManyRequests();
})->with(['mixpost.password.email', 'mixpost.password.store']);
