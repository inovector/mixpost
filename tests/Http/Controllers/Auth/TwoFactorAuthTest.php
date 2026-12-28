<?php

use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Inertia\Testing\AssertableInertia as Assert;
use Inovector\Mixpost\Models\User;
use Inovector\Mixpost\Support\RecoveryCode;
use PragmaRX\Google2FA\Google2FA;

function twoFactorUser(bool $enabled = true): User
{
    $user = User::factory()->create([
        'email' => 'jane@example.com',
        'password' => Hash::make('secret-password'),
    ]);

    if ($enabled) {
        $user->twoFactorAuth()->create([
            'secret_key' => app(Google2FA::class)->generateSecretKey(),
            'recovery_codes' => RecoveryCode::generateMany(),
            'confirmed_at' => Carbon::now(),
        ]);
    }

    return $user->fresh();
}

function currentCode(User $user): string
{
    return app(Google2FA::class)->getCurrentOtp($user->twoFactorAuthSecretKey());
}

function twoFactorChallenge(User $user): array
{
    return ['login.id' => $user->id, 'login.expires_at' => Carbon::now('UTC')->addMinutes(10)->getTimestamp()];
}

function passwordConfirmed(): array
{
    return ['auth.password_confirmed_at' => time()];
}

it('asks for a code after the password when two factor authentication is on', function () {
    twoFactorUser();

    $this->post(route('mixpost.login'), [
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])->assertRedirect(route('mixpost.two-factor.login'));

    $this->assertGuest();

    $this->get(route('mixpost.two-factor.login'))
        ->assertOk()
        ->assertInertia(fn (Assert $page) => $page->component('Auth/TwoFactorLogin'));
});

it('does not ask for a code when the password is wrong', function () {
    twoFactorUser();

    $this->post(route('mixpost.login'), [
        'email' => 'jane@example.com',
        'password' => 'wrong-password',
    ])->assertSessionHasErrors('email');

    $this->assertGuest();
    expect(session('login.id'))->toBeNull();
});

it('logs in without a code when two factor authentication is off for the user', function () {
    $user = twoFactorUser(enabled: false);

    $this->post(route('mixpost.login'), [
        'email' => 'jane@example.com',
        'password' => 'secret-password',
    ])->assertRedirect(route('mixpost.dashboard'));

    $this->assertAuthenticatedAs($user);
});

it('sends to the login page when no password was accepted first', function () {
    twoFactorUser();

    $this->get(route('mixpost.two-factor.login'))->assertRedirect(route('mixpost.login'));
    $this->post(route('mixpost.two-factor.login'), ['code' => '123456'])->assertRedirect(route('mixpost.login'));
});

it('logs in with a code from the authenticator app', function () {
    $user = twoFactorUser();

    $this->withSession(twoFactorChallenge($user))
        ->post(route('mixpost.two-factor.login'), ['code' => currentCode($user)])
        ->assertRedirect(route('mixpost.dashboard'));

    $this->assertAuthenticatedAs($user);
    expect(session('login.id'))->toBeNull();
});

it('does not accept the same code twice', function () {
    $user = twoFactorUser();
    $code = currentCode($user);

    $this->withSession(twoFactorChallenge($user))
        ->post(route('mixpost.two-factor.login'), ['code' => $code]);

    auth()->logout();

    $this->withSession(twoFactorChallenge($user))
        ->post(route('mixpost.two-factor.login'), ['code' => $code])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

it('rejects a wrong code', function () {
    $user = twoFactorUser();

    $this->withSession(twoFactorChallenge($user))
        ->post(route('mixpost.two-factor.login'), ['code' => '000000'])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

it('logs in with a recovery code and replaces it', function () {
    $user = twoFactorUser();
    $code = $user->twoFactorRecoveryCodes()[0];

    $this->withSession(twoFactorChallenge($user))
        ->post(route('mixpost.two-factor.login'), ['recovery_code' => $code])
        ->assertRedirect(route('mixpost.dashboard'));

    $this->assertAuthenticatedAs($user);

    $codes = $user->fresh()->twoFactorRecoveryCodes();
    expect($codes)->toHaveCount(8)->not->toContain($code);
});

it('rejects a wrong recovery code', function () {
    $user = twoFactorUser();

    $this->withSession(twoFactorChallenge($user))
        ->post(route('mixpost.two-factor.login'), ['recovery_code' => 'not-a-code'])
        ->assertSessionHasErrors('recovery_code');

    $this->assertGuest();
});

it('refuses the right code after too many wrong ones, also in a new session from another address', function () {
    $user = twoFactorUser();

    foreach (range(1, 5) as $i) {
        $this->withSession(twoFactorChallenge($user))->post(route('mixpost.two-factor.login'), ['code' => '12345']);
    }

    $this->flushSession();

    $this->withSession(twoFactorChallenge($user))
        ->withServerVariables(['REMOTE_ADDR' => '10.0.0.9'])
        ->post(route('mixpost.two-factor.login'), ['code' => currentCode($user)])
        ->assertSessionHasErrors('code');

    $this->assertGuest();
});

it('counts the wrong codes again from zero after logging in', function () {
    $user = twoFactorUser();

    foreach (range(1, 4) as $i) {
        $this->withSession(twoFactorChallenge($user))->post(route('mixpost.two-factor.login'), ['code' => '12345']);
    }

    $this->withSession(twoFactorChallenge($user))
        ->post(route('mixpost.two-factor.login'), ['code' => currentCode($user)])
        ->assertRedirect(route('mixpost.dashboard'));

    $this->assertAuthenticatedAs($user);
    expect(RateLimiter::attempts("mixpost-two-factor-login:$user->id"))->toBe(0);
});

it('asks for the password again when the code comes too late', function () {
    $user = twoFactorUser();

    $this->post(route('mixpost.login'), ['email' => 'jane@example.com', 'password' => 'secret-password']);

    $this->travel(11)->minutes();

    $this->post(route('mixpost.two-factor.login'), ['code' => currentCode($user)])
        ->assertRedirect(route('mixpost.login'));

    $this->assertGuest();
});

it('asks for the password before changing two factor authentication', function () {
    $this->actingAs(twoFactorUser(enabled: false));

    $this->postJson(route('mixpost.profile.two-factor-auth.enable'))
        ->assertUnprocessable()
        ->assertJsonValidationErrors('confirm_password');
});

it('confirms the password', function () {
    $this->actingAs(twoFactorUser(enabled: false));

    $this->post(route('mixpost.profile.confirmPassword'), ['password' => 'wrong'])
        ->assertSessionHasErrors('password');
    expect(session('auth.password_confirmed_at'))->toBeNull();

    $this->post(route('mixpost.profile.confirmPassword'), ['password' => 'secret-password'])
        ->assertSessionHasNoErrors();
    expect(session('auth.password_confirmed_at'))->not->toBeNull();
});

it('turns two factor authentication on once a code is confirmed', function () {
    $user = twoFactorUser(enabled: false);
    $this->actingAs($user)->withSession(passwordConfirmed());

    $this->postJson(route('mixpost.profile.two-factor-auth.enable'))
        ->assertOk()
        ->assertJsonStructure(['svg', 'secret_key']);

    $user->refresh();
    expect($user->hasTwoFactorAuthEnabled())->toBeFalse();

    $this->postJson(route('mixpost.profile.two-factor-auth.confirm'), ['code' => '000000'])
        ->assertUnprocessable()
        ->assertJsonValidationErrors('code');

    $this->postJson(route('mixpost.profile.two-factor-auth.confirm'), ['code' => currentCode($user)])
        ->assertOk()
        ->assertJsonCount(8, 'recovery_codes');

    expect($user->fresh()->hasTwoFactorAuthEnabled())->toBeTrue();
});

it('does not start a new setup while two factor authentication is on', function () {
    $this->actingAs(twoFactorUser())->withSession(passwordConfirmed());

    $this->postJson(route('mixpost.profile.two-factor-auth.enable'))->assertForbidden();
});

it('shows and regenerates the recovery codes', function () {
    $user = twoFactorUser();
    $old = $user->twoFactorRecoveryCodes();
    $this->actingAs($user)->withSession(passwordConfirmed());

    $this->getJson(route('mixpost.profile.two-factor-auth.showRecoveryCodes'))
        ->assertOk()
        ->assertJsonPath('recovery_codes', $old);

    $new = $this->postJson(route('mixpost.profile.two-factor-auth.regenerateRecoveryCodes'))
        ->assertOk()
        ->json('recovery_codes');

    expect($new)->toHaveCount(8)->not->toEqual($old);
});

it('turns two factor authentication off', function () {
    $user = twoFactorUser();
    $this->actingAs($user)->withSession(passwordConfirmed());

    $this->deleteJson(route('mixpost.profile.two-factor-auth.disable'))->assertNoContent();

    expect($user->fresh()->hasTwoFactorAuthEnabled())->toBeFalse();
});

it('passes the two factor state to the profile page', function () {
    $this->actingAs(twoFactorUser());

    $this->get(route('mixpost.profile.index'))
        ->assertInertia(fn (Assert $page) => $page
            ->component('Profile')
            ->where('isTwoFactorAuthEnabled', true)
            ->where('userHasTwoFactorAuthEnabled', true)
        );
});
