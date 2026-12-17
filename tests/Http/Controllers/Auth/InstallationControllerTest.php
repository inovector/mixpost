<?php

use Illuminate\Support\Facades\Hash;
use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Facades\Settings;
use Inovector\Mixpost\Models\User;

$admin = [
    'name' => 'Jane Doe',
    'email' => 'jane@example.com',
    'password' => 'secret-password',
    'password_confirmation' => 'secret-password',
    'timezone' => 'Europe/Chisinau',
];

it('shows the installation when there are no users', function () {
    $this->get(route('mixpost.installation'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page
            ->component('Auth/Installation')
            ->has('timezoneList')
        );
});

it('creates the admin and signs them in', function () use ($admin) {
    $this->post(route('mixpost.installation'), $admin)->assertRedirect(route('mixpost.dashboard'));

    $user = User::where('email', 'jane@example.com')->first();

    expect($user)->not->toBeNull()
        ->and($user->name)->toBe('Jane Doe')
        ->and(Hash::check('secret-password', $user->password))->toBeTrue()
        ->and($user->email_verified_at)->not->toBeNull()
        ->and(Settings::get('timezone'))->toBe('Europe/Chisinau')
        ->and(Settings::get('admin_email'))->toBe('jane@example.com');

    $this->assertAuthenticatedAs($user);
});

it('validates the admin account', function () use ($admin) {
    $this->post(route('mixpost.installation'), [...$admin, 'password_confirmation' => 'other'])
        ->assertSessionHasErrors('password');

    $this->post(route('mixpost.installation'), [...$admin, 'email' => 'not-an-email'])
        ->assertSessionHasErrors('email');

    expect(User::count())->toBe(0);
});

it('is closed once a user exists', function () use ($admin) {
    User::factory()->create();

    $this->get(route('mixpost.installation'))->assertRedirect(route('mixpost.login'));

    $this->post(route('mixpost.installation'), $admin)->assertForbidden();

    expect(User::where('email', 'jane@example.com')->exists())->toBeFalse();
});
