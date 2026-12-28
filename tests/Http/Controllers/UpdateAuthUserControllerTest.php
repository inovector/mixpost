<?php

use Inovector\Mixpost\Models\User;

beforeEach(function () {
    test()->user = User::factory()->create();
});

it('can update the auth user', function () {
    $this->actingAs(test()->user);

    $data = [
        'name' => 'name',
        'email' => 'test@mail.com',
        'current_password' => 'password',
    ];

    $this->putJson(route('mixpost.profile.updateUser'), $data)->assertStatus(302);

    test()->user->refresh();

    expect(test()->user->name)->toBe('name')
        ->and(test()->user->email)->toBe('test@mail.com');
});

it('does not ask for the password when the email stays the same', function () {
    $this->actingAs(test()->user);

    $this->putJson(route('mixpost.profile.updateUser'), ['name' => 'name', 'email' => test()->user->email])
        ->assertStatus(302);

    expect(test()->user->fresh()->name)->toBe('name');
});

it('does not change the email without the current password', function (array $password) {
    $this->actingAs(test()->user);

    $this->putJson(route('mixpost.profile.updateUser'), ['name' => 'name', 'email' => 'test@mail.com'] + $password)
        ->assertStatus(422)
        ->assertJsonValidationErrors(['current_password']);

    expect(test()->user->fresh())
        ->name->toBe(test()->user->name)
        ->email->toBe(test()->user->email);
})->with([
    'missing' => [[]],
    'wrong' => [['current_password' => 'wrong-password']],
    'not text' => [['current_password' => ['password']]],
]);

it('limits the guesses of the current password across the forms that ask for it', function () {
    $this->actingAs(test()->user);

    foreach (range(1, 5) as $i) {
        $this->putJson(route('mixpost.profile.updateUser'), ['name' => 'name', 'email' => 'test@mail.com', 'current_password' => 'wrong'])->assertStatus(422);
        $this->postJson(route('mixpost.profile.confirmPassword'), ['password' => 'wrong'])->assertStatus(422);
    }

    $this->putJson(route('mixpost.profile.updatePassword'), ['current_password' => 'wrong'])->assertTooManyRequests();
});

it('can show validation on update the auth user', function () {
    $this->actingAs(test()->user);

    $this->putJson(route('mixpost.profile.updateUser'))
        ->assertStatus(422)
        ->assertJsonValidationErrors(['name', 'email']);
});

it('can prevent unauthorized users to update the auth user', function () {
    $this->putJson(route('mixpost.profile.updateUser'))->assertUnauthorized();
});
