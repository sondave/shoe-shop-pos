<?php

use App\Models\User;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;

test('reset password link screen can be rendered', function () {
    $response = $this->get('/forgot-password');

    $response->assertStatus(200);
});

test('reset password link can be requested', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->get('/forgot-password');

    $response = $this->post('/forgot-password', ['email' => $user->email]);

    $response->assertRedirectBack()
        ->assertSessionHas(
            'status',
            'If an account exists for that email address, a password reset link will be sent shortly.',
        );

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $message = $notification->toMail($user);

        expect($message->actionUrl)->toBe(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ]));

        return true;
    });
});

test('unknown email addresses receive a generic reset-link confirmation', function () {
    Notification::fake();

    $this->get('/forgot-password');

    $response = $this->post('/forgot-password', ['email' => 'unknown@example.com']);

    $response->assertRedirectBack()
        ->assertSessionHas(
            'status',
            'If an account exists for that email address, a password reset link will be sent shortly.',
        );

    Notification::assertNothingSent();
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->get(route('password.reset', [
            'token' => $notification->token,
            'email' => $user->email,
        ]));

        $response->assertOk()
            ->assertInertia(fn ($page) => $page
                ->component('auth/ResetPassword')
                ->where('email', $user->email)
                ->where('token', $notification->token));

        return true;
    });
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $user = User::factory()->create();

    $this->post('/forgot-password', ['email' => $user->email]);

    Notification::assertSentTo($user, ResetPassword::class, function ($notification) use ($user) {
        $response = $this->post('/reset-password', [
            'token' => $notification->token,
            'email' => $user->email,
            'password' => 'password',
            'password_confirmation' => 'password',
        ]);

        $response
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('login'));

        return true;
    });
});
