<?php

use App\Models\User;
use Laravel\Fortify\Features;

test('login screen can be rendered', function () {
    $response = $this->get(route('login'));

    $response->assertOk();
});

test('users can authenticate and reach the dashboard for their role', function (string $role, string $dashboardRoute) {
    $user = User::factory()->create(['role' => $role]);

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response
        ->assertSessionHasNoErrors()
        ->assertRedirect(route($dashboardRoute));

    $this->assertAuthenticatedAs($user);
})->with([
    'Main Assy' => ['main_assy', 'main-assy.dashboard'],
    'Auto Line' => ['auto_line', 'auto-line.dashboard'],
    'Quality' => ['quality', 'quality.dashboard'],
    'Project Owner' => ['project_owner', 'dashboard'],
]);

test('users can not authenticate with invalid password', function () {
    $user = User::factory()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'wrong-password',
    ]);

    $response->assertSessionHasErrorsIn('email');

    $this->assertGuest();
});

test('users with two factor enabled are redirected to two factor challenge', function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $response = $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ]);

    $response->assertRedirect(route('two-factor.login'));
    $this->assertGuest();
});

test('users can logout', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->post(route('logout'));

    $response->assertRedirect(route('home'));

    $this->assertGuest();
});


test('assigned username can authenticate without changing the email field contract', function () {
    $user = User::factory()->create(['username' => 'quality.ops', 'role' => 'quality']);

    $this->post(route('login.store'), [
        'email' => 'QUALITY.OPS',
        'password' => 'password',
    ])->assertRedirect(route('quality.dashboard'));

    $this->assertAuthenticatedAs($user);
});

test('an authenticated account without verified email cannot open a workspace', function () {
    $user = User::factory()->unverified()->create(['role' => 'main_assy']);

    $this->actingAs($user)->get(route('main-assy.dashboard'))
        ->assertRedirect(route('verification.notice'));
});
